<?php

namespace oihana\validations\rules ;

use Stringable;

use Somnambulist\Components\Validation\Exceptions\ParameterException;
use Somnambulist\Components\Validation\Rule;

use oihana\validations\enums\Rules;

/**
 * Validates that a value is a date strictly **after** a reference moment — a
 * drop-in replacement for the `after` rule that ships with Somnambulist.
 *
 * The shipped one cannot be used on a field that may be absent. It does not skip
 * a missing attribute : it hands `null` to a parameter typed `string` and dies
 * with a `TypeError`, and it raises a `ParameterException` on a value that is not
 * a date at all. Both are fatal, so a request carrying an optional date — or a
 * misspelt one — ends in a **500** instead of the validation failure it is.
 * Composing `date|after:…` does not help : the validation loop runs every rule of
 * an attribute, even after one has already failed, so the unsafe one is reached
 * anyway.
 *
 * This one draws the line where it belongs, between the two sides of a validation :
 *
 * - the **value** comes from a caller, so it never raises. Absent or empty, it
 *   passes (declare `Rules::REQUIRED` separately when the field is mandatory) ;
 *   anything that is not a readable date — a number, a boolean, a list, plain
 *   nonsense — simply fails, which is what a `422` is made of ;
 * - the **reference** comes from the declaration, so a broken one raises. A rule
 *   pointed at a moment nobody can read is a defect in the code, and silently
 *   refusing every request would hide it.
 *
 * It is registered under the **same name** as the rule it replaces, so nothing
 * written against `after` has to change — only its behaviour does :
 *
 * ```php
 * $validator->addRule( Rules::AFTER , new AfterRule() ) ;
 *
 * // unchanged, and no longer fatal when the field is left out
 * [ 'validThrough' => after( 'yesterday' ) ]
 * ```
 *
 * The reference is any expression {@see strtotime()} understands, absolute or
 * relative, exactly like the rule it stands in for.
 *
 * @package oihana\validations\rules
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.0.6
 */
class AfterRule extends Rule
{
    /**
     * The rule name, as registered in the validation factory — the name of the
     * rule it replaces.
     * @see Rules::AFTER
     */
    public const string NAME = Rules::AFTER ;

    /**
     * The name of the reference parameter.
     */
    public const string TIME = 'time' ;

    /**
     * The parameters filled from the `after:<reference>` expression.
     * @var array<int,string>
     */
    protected array $fillableParams = [ self::TIME ] ;

    /**
     * The message pattern used when the value is not a date after the reference.
     * @var string
     */
    protected string $message = "The :attribute must be a date after :time." ;

    /**
     * Checks whether the given value is a date strictly after the reference.
     *
     * @param mixed $value The value to validate.
     *
     * @return bool True when the value is absent, or a readable date after the reference.
     *
     * @throws ParameterException When the declared reference is missing or cannot be read.
     */
    public function check( mixed $value ) :bool
    {
        $this->assertHasRequiredParameters( $this->fillableParams ) ;

        // An absent value is not a violation : requiredness is a separate rule.
        if ( $value === null || $value === '' )
        {
            return true ;
        }

        $moment = $this->timestamp( $value ) ;

        // Not a date at all : a refusal, never a crash — it came from a caller.
        if ( $moment === null )
        {
            return false ;
        }

        return $moment > $this->reference() ;
    }

    /**
     * The reference moment the value is compared against.
     *
     * @return int
     *
     * @throws ParameterException When the declared reference cannot be read.
     */
    protected function reference() :int
    {
        $reference = $this->timestamp( $this->parameter( self::TIME ) ) ;

        if ( $reference === null )
        {
            // The reference is written in the declaration, not sent by a caller :
            // an unreadable one is a defect, and it has to be loud.
            throw new ParameterException
            (
                sprintf( 'The "%s" rule was given a reference that is not a readable date.' , self::NAME )
            ) ;
        }

        return $reference ;
    }

    /**
     * Reads a value as a unix timestamp, or null when it is not a readable date.
     *
     * @param mixed $value
     *
     * @return int|null
     */
    protected function timestamp( mixed $value ) :?int
    {
        if ( !is_string( $value ) && !$value instanceof Stringable )
        {
            return null ;
        }

        $value = trim( (string) $value ) ;

        if ( $value === '' )
        {
            return null ;
        }

        $timestamp = strtotime( $value ) ;

        return $timestamp === false ? null : $timestamp ;
    }
}
