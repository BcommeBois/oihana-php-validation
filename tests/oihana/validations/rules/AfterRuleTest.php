<?php

namespace tests\oihana\validations\rules;

use PHPUnit\Framework\TestCase;

use Somnambulist\Components\Validation\Exceptions\ParameterException;
use Somnambulist\Components\Validation\Factory;

use oihana\validations\enums\Rules;
use oihana\validations\rules\AfterRule;

use function oihana\validations\rules\helpers\after;

/**
 * Coverage for {@see AfterRule} — the drop-in replacement for the `after` rule
 * shipped with Somnambulist.
 *
 * The line the suite pins is where the two sides of a validation differ : the
 * **value** comes from a caller and may never raise, whatever shape it takes ;
 * the **reference** comes from the declaration and must raise when it is broken,
 * because refusing every request in silence would hide the defect.
 *
 * The last two cases matter most : registered under the name it replaces, the
 * rule takes over — the same rule string that used to be fatal now yields a
 * plain validation failure.
 */
final class AfterRuleTest extends TestCase
{
    /**
     * Builds the rule with its reference filled, the way the factory does from
     * an `after:<reference>` expression.
     *
     * @param string $reference
     *
     * @return AfterRule
     */
    private function rule( string $reference = 'yesterday' ) :AfterRule
    {
        $rule = new AfterRule() ;

        $rule->fillParameters( [ $reference ] ) ;

        return $rule ;
    }

    public function testNameConstantMatchesTheRuleItReplaces() :void
    {
        $this->assertSame( Rules::AFTER , AfterRule::NAME ) ;
        $this->assertSame( 'after' , AfterRule::NAME ) ;
    }

    // ------- the value : never raises

    /**
     * The case the shipped rule dies on : an optional field left out.
     */
    public function testAnAbsentValuePasses() :void
    {
        $this->assertTrue( $this->rule()->check( null ) ) ;
        $this->assertTrue( $this->rule()->check( '' ) ) ;
    }

    public function testADateAfterTheReferencePasses() :void
    {
        $this->assertTrue( $this->rule()->check( '2099-01-01' ) ) ;
        $this->assertTrue( $this->rule( '2016-12-31' )->check( '2017-01-01' ) ) ;
    }

    public function testADateBeforeTheReferenceFails() :void
    {
        $this->assertFalse( $this->rule()->check( '2001-01-01' ) ) ;
        $this->assertFalse( $this->rule( '2016-12-31' )->check( '2016-12-30' ) ) ;
    }

    /**
     * Strictly after : the reference itself is not after itself.
     */
    public function testTheReferenceItselfFails() :void
    {
        $this->assertFalse( $this->rule( '2016-12-31 09:56:02' )->check( '2016-12-31 09:56:02' ) ) ;
    }

    /**
     * The second case the shipped rule dies on : a value that is not a date.
     * Every one of these is a refusal — a `422` — and not one of them raises.
     */
    public function testAValueThatIsNotAReadableDateFails() :void
    {
        foreach ( [ 'banana' , '   ' , '13/10/2025 99:99' , 42 , 3.14 , true , false , [ '2099-01-01' ] , new \stdClass() ] as $value )
        {
            $this->assertFalse
            (
                $this->rule()->check( $value ) ,
                'an unreadable value must be refused, not thrown: ' . get_debug_type( $value )
            ) ;
        }
    }

    /**
     * A relative reference is read at check time, exactly like the shipped rule.
     */
    public function testARelativeReferenceIsHonoured() :void
    {
        $this->assertTrue ( $this->rule( 'yesterday' )->check( date( 'Y-m-d' , strtotime( '+2 days' ) ) ) ) ;
        $this->assertFalse( $this->rule( 'tomorrow'  )->check( date( 'Y-m-d' , strtotime( '-2 days' ) ) ) ) ;
    }

    // ------- the reference : raises, on purpose

    public function testAnUnreadableReferenceRaises() :void
    {
        $this->expectException( ParameterException::class ) ;

        $this->rule( 'not a moment' )->check( '2099-01-01' ) ;
    }

    public function testAMissingReferenceRaises() :void
    {
        $this->expectException( ParameterException::class ) ;

        new AfterRule()->check( '2099-01-01' ) ;
    }

    /**
     * A broken reference is only reported once there is something to compare :
     * an absent value short-circuits before the reference is read, so an
     * optional field never fails on a rule it does not reach.
     */
    public function testAnAbsentValueDoesNotReachTheReference() :void
    {
        $this->assertTrue( $this->rule( 'not a moment' )->check( null ) ) ;
    }

    // ------- the replacement itself

    /**
     * The rule shipped with the library is fatal on the two shapes this one
     * refuses. Pinned here so the defect being fixed stays visible, and so the
     * day upstream fixes it we find out.
     */
    public function testTheShippedRuleIsFatalOnBothShapes() :void
    {
        foreach ( [ [ 'validThrough' => null ] , [ 'validThrough' => 'banana' ] ] as $input )
        {
            try
            {
                new Factory()->validate( $input , [ 'validThrough' => after( 'yesterday' ) ] ) ;

                $this->fail( 'the shipped rule was expected to raise on: ' . json_encode( $input ) ) ;
            }
            catch ( \Throwable $e )
            {
                $this->assertNotInstanceOf( \PHPUnit\Framework\AssertionFailedError::class , $e ) ;
            }
        }
    }

    /**
     * Registered under the name it replaces, the rule takes over : the very same
     * rule string now yields a validation failure instead of a fatal error, and
     * an absent value passes.
     */
    public function testRegisteringItUnderTheSameNameReplacesTheShippedRule() :void
    {
        $factory = new Factory() ;

        $factory->addRule( Rules::AFTER , new AfterRule() ) ;

        $rules = [ 'validThrough' => after( 'yesterday' ) ] ;

        $this->assertTrue ( $factory->validate( [ 'validThrough' => null         ] , $rules )->passes() , 'an absent value passes' ) ;
        $this->assertTrue ( $factory->validate( [                                ] , $rules )->passes() , 'an omitted field passes' ) ;
        $this->assertTrue ( $factory->validate( [ 'validThrough' => '2099-01-01' ] , $rules )->passes() ) ;
        $this->assertFalse( $factory->validate( [ 'validThrough' => 'banana'     ] , $rules )->passes() , 'an unreadable value fails instead of raising' ) ;
        $this->assertFalse( $factory->validate( [ 'validThrough' => '2001-01-01' ] , $rules )->passes() ) ;
    }
}
