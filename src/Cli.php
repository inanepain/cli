<?php

/**
 * Inane: Cli
 *
 * Utilities to simplify working with the console.
 *
 * $Id$
 * $Date$
 *
 * PHP version 8.5
 *
 * @author   James Logsdon <dwarf@girsbrain.org>
 * @author   Philip Michael Raab<philip@cathedral.co.za>
 * @package  inanepain\cli
 * @category cli
 *
 * @license  UNLICENSE
 * @license  https://unlicense.org/UNLICENSE UNLICENSE
 *
 * _version_ $version
 */

declare(strict_types = 1);

namespace Inane\Cli;

use Exception;
use Inane\Cli\Shell\Environment as ShellEnv;

use function array_slice;
use function count;
use function defined;
use function function_exists;
use function getenv;
use function grapheme_strlen;
use function grapheme_substr;
use function implode;
use function max;
use function mb_detect_encoding;
use function mb_strlen;
use function mb_strwidth;
use function mb_substr;
use function min;
use function preg_last_error;
use function preg_match;
use function preg_match_all;
use function preg_split;
use function str_pad;
use function strlen;
use function strspn;
use function substr;
use function version_compare;

use const false;
use const INTL_ICU_VERSION;
use const null;
use const PCRE_VERSION;
use const PHP_SAPI;
use const PREG_SPLIT_DELIM_CAPTURE;
use const PREG_SPLIT_NO_EMPTY;
use const true;

/**
 * Cli
 *
 * TODO: version bump
 *
 * @version 0.12.0
 */
class Cli {
    /**
     * The current version of the CLI application.
     *
     * @var string VERSION The version number of the CLI application.
     */
    public const string VERSION = '0.12.0';

    /**
     * Get Shell Environment
     *
     * - None
     * - Interactive
     * - NonInteractive
     *
     * @return ShellEnv
     */
    public static function shellEnv(): ShellEnv {
        if (Streams::isTty()) return ShellEnv::Interactive;
        elseif (PHP_SAPI === 'cli') return ShellEnv::NonInteractive;

        return ShellEnv::None;
    }

    /**
     * Is shell environment
     *
     * @param bool $isInteractive - Is interactive terminal
     *
     * @return bool
     */
    public static function isCli(bool $isInteractive = false): bool {
        if ($isInteractive) return Streams::isTty();

        return (PHP_SAPI === 'cli');
    }

    /**
     * True if using an interactive terminal.
     *
     * @return bool
     */
    public static function isTty(): bool {
        return Streams::isTty();
    }

    /**
     * True if running on the PHP built-in server.
     *
     * @since 0.11.2
     *
     * @return bool
     */
    public static function isCliServer(): bool {
        return (PHP_SAPI === 'cli-server');
    }

    /**
     * Plays a beep sound
     *
     * @return void
     */
    public static function beep(): void {
        echo "\x07";
    }

    /**
     * Handles rendering strings. If extra scalar arguments are given after the `$msg `,
     * the string will be rendered with `sprintf`. If the second argument is an `array `,
     * then each key in the array will be the placeholder name. Placeholders are of the
     * format {:key}.
     *
     * @param string           $msg        The message to render.
     * @param array|string|int ...$options Additional options for the output. Either scalar arguments or a single array argument.
     *
     * @return string  The rendered string.
     */
    public static function render(string $msg = '', array|string|int ...$options): string {
        return Streams::render($msg, ...$options);
    }

    /**
     * Shortcut for printing to `STDOUT`. The message and parameters are passed
     * through `sprintf` before output.
     *
     * @see render
     *
     * @param array|string|int ...$options Additional options for the output. Either scalar arguments or a single array argument.
     *
     * @param string           $msg        The message to output in `printf` format.
     *
     * @return void
     *
     */
    public static function out(string $msg = '', array|string|int ...$options): void {
        Streams::out($msg, ...$options);
    }

    /**
     * Pads `$msg` to the width of the shell before passing to `cli\out`.
     *
     * @see out()
     *
     * @param array|string|int ...$options Additional options for the output. Either scalar arguments or a single array argument.
     *
     * @param string           $msg        The message to pad and pass on.
     *
     * @return void
     */
    public static function outPadded(string $msg = '', array|string|int ...$options): void {
        Streams::outPadded($msg, ...$options);
    }

    /**
     * Outputs a line of text to the CLI.
     *
     * Message sent to `STDOUT` with a newline appended. See `\Inane\Cli\Cli::out` for
     * more documentation.
     *
     * @see out()
     *
     * @param string           $msg        The message to output in `printf` format. Defaults to an empty string.
     * @param array|string|int ...$options Additional options for the output. Either scalar arguments or a single array argument.
     *
     * @return void
     */
    public static function line(string $msg = '', array|string|int ...$options): void {
        Streams::line($msg, ...$options);
    }

    /**
     * Shortcut for printing to `STDERR`. The message and parameters are passed
     * through `sprintf` before output.
     *
     * @param string           $msg        The message to output in `printf` format. Defaults to an empty string.
     * @param array|string|int ...$options Additional options for the output. Either scalar arguments or a single array argument.\
     *
     * @return void
     */
    public static function err(string $msg = '', array|string|int ...$options): void {
        Streams::err($msg, ...$options);
    }

    /**
     * get input from the terminal
     *
     * Takes input from `STDIN` in the given format. If an end-of-transmission
     * character is sent (^D), an exception is thrown.
     *
     * @param null|string $format  A valid input format. See `fscanf`. If null all input to first newline as string.
     * @param mixed       $default Value to return if not an interactive terminal.
     * @param bool        $hide    If true will hide what the user types in.
     *
     * @return mixed        The input with whitespace trimmed.
     *
     * @throws Exception    Thrown if ctrl-D (EOT) is sent as input.
     */
    public static function input(?string $format = null, mixed $default = null, bool $hide = false): mixed {
        return Streams::input(format: $format, hide: $hide, default: $default);
    }

    /**
     * Prompt the user for input using stream_select() instead of readline().
     *
     * @param null|string $format  A valid input format. See `fscanf`. If null all input to first newline as string.
     * @param null|int    $timeout Timeout in seconds (null = wait forever).
     * @param bool        $hidden  If true, input is hidden (for passwords).
     *
     * @return bool|int|float|string The user's input (or true on timeout and false on error).
     */
    public static function inputStreamSelect(?string $format = null, ?int $timeout = null, bool $hidden = false): bool|int|float|string {
        return Streams::inputStreamSelect(format: $format, timeout: $timeout, hidden: $hidden);
    }

    /**
     * Displays an input prompt. If no default value is provided, the prompt will
     * continue displaying until input is received.
     *
     * $default:
     * - `null` if no input is received, a `null` is returned.
     * - `false` the prompt will continue displaying until input is received.
     *
     * @since _VERSION_
     *
     * @see   input()
     *
     * @param null|false|string $default  A default value if the user provides no input.
     * @param string            $marker   A string to append to the question and default value on display.
     * @param boolean           $hide     If the user input should be hidden
     *
     * @param string            $question The question to ask the user.
     *
     * @return null|string  The users input or the default value or `null` if no input was received.
     *
     */
    public static function prompt(string $question, null|false|string $default = null, string $marker = ': ', bool $hide = false): string|null {
        return Streams::prompt($question, $default, $marker, $hide);
    }

    /**
     * Prompt the user for input using stream_select() instead of readline().
     *
     * @param string                $question The question to display to the user.
     * @param null|int|float|string $default  Default value if user presses Enter (optional).
     * @param string                $marker   A string to append to the question and default value on display.
     * @param null|string           $format   A valid input format. See `fscanf`. If null all input to first newline as string.
     * @param null|int              $timeout  Timeout in seconds (null = wait forever).
     * @param bool                  $hidden   If true, input is hidden (for passwords).
     *
     * @return int|float|string The user's input (or default if nothing entered).
     */
    public static function promptStreamSelect(string $question, null|int|float|string $default = null, string $marker = ': ', ?string $format = null, ?int $timeout = null, bool $hidden = false,
    ): int|float|string {
        return Streams::promptStreamSelect($question, $default, $marker, $format, $timeout, $hidden);
    }

    /**
     * Presents a user with a multiple choice question, useful for 'yes/no' type
     * questions (which this function defaults too).
     *
     * @see                           prompt()
     *
     * @param string $question The question to ask the user.
     * @param string $choice   A string of characters allowed as a response. Case is ignored.
     * @param string $default  The default choice.
     *
     * @return string  The users choice.
     * @internal                      param string $valid  A string of characters allowed as a response. Case
     *                                is ignored.
     */
    public static function choose(string $question, string $choice = 'yn', string $default = 'n'): string {
        return Streams::choose($question, $choice, $default);
    }

    /**
     * Does the same as `choose`, but always asks yes/no and returns a boolean
     *
     * @see choose()
     *
     * @param string $question The question to ask the user.
     * @param bool   $default  The default choice, `true` for *Yes* and `false` for *No*.
     *
     * @return bool
     */
    public static function confirm(string $question, bool $default = false): bool {
        $result = static::choose($question, 'yn', $default ? 'y' : 'n');

        return $result === 'y';
    }

    /**
     * Displays an array of strings as a menu where a user can enter a number to
     * choose an option. The array must be a single dimension with either strings
     * or objects with a `__toString()` method.
     *
     * @see line()
     * @see input()
     * @see err()
     *
     * @param array                 $items   The list of items the user can choose from.
     * @param null|int|string|false $default The index of the default item.
     * @param string                $title   The message displayed to the user when prompted.
     * @param int                   $start   Optional start value for menu. default 0, some people prefer 1.
     *
     * @return int|string|false  The index of the chosen item.
     */
    public static function menu(array $items, int|string|false|null $default = null, string $title = 'Choose an item', int $start = 0): int|string|false {
        return Streams::menu($items, $default, $title, $start);
    }

    /**
     * Attempts an encoding-safe way of getting string length. If intl extension or PCRE with '\X' or mb_string extension aren't
     * available, it falls back to basic strlen.
     *
     * @param string      $str      The string to check.
     * @param bool|string $encoding Optional. The encoding of the string. Default false.
     *
     * @return int  Numeric value that represents the string's length
     */
    public static function safeStrlen(string $str, bool|string $encoding = false): int {
        // Allow for selective testing - "1" bit set tests grapheme_strlen(), "2" preg_match_all('/\X/u'), "4" mb_strlen(), "other" strlen().
        $test_safe_strlen = getenv('PHP_CLI_TOOLS_TEST_SAFE_STRLEN');

        // Assume UTF-8 if no encoding given - `grapheme_strlen()` will return null if given non-UTF-8 string.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUseIcu() && null !== ($length = grapheme_strlen($str))) {
            if (!$test_safe_strlen || ($test_safe_strlen & 1)) {
                return $length;
            }
        }
        // Assume UTF-8 if no encoding given - `preg_match_all()` will return false if given non-UTF-8 string.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUsePcreX() && false !== ($length = preg_match_all('/\X/u', $str))) {
            if (!$test_safe_strlen || ($test_safe_strlen & 2)) {
                return $length;
            }
        }
        // Legacy encodings and old PHPs will reach here.
        if (function_exists('mb_strlen') && ($encoding || function_exists('mb_detect_encoding'))) {
            if (!$encoding)
                $encoding = mb_detect_encoding($str, null, true /*strict*/);

            $length = $encoding ? mb_strlen($str, $encoding) : mb_strlen($str); // mbstring funcs can fail if given `$encoding` arg that evals to false.
            if ('UTF-8' === $encoding) {
                // Subtract combining characters.
                $length -= preg_match_all(static::getUnicodeRegexes()[1], $str);
            }
            if (!$test_safe_strlen || ($test_safe_strlen & 4))
                return $length;
        }

        return strlen($str);
    }

    /**
     * Attempts an encoding-safe way of getting a substring. If intl extension or PCRE with '\X' or mb_string extension aren't
     * available, it falls back to substr().
     *
     * @param string        $str      The input string.
     * @param int           $start    The starting position of the substring.
     * @param null|int|bool $length   Optional, unless $is_width is set. Maximum length of the substring. Default false. Negative not supported.
     * @param int|bool      $is_width Optional. If set and encoding is UTF-8, $length (which must be specified) is interpreted as spacing width. Default false.
     * @param string|bool   $encoding Optional. The encoding of the string. Default false.
     *
     * @return bool|string  False if given unsupported args, otherwise substring of string specified by start and length parameters
     */
    public static function safeSubstr(string $str, int $start, bool|int|null $length = false, bool|int $is_width = false, bool|string $encoding = false): bool|string {
        // Negative $length or $is_width and $length not specified aren't supported.
        if ($length < 0 || ($is_width && (null === $length || false === $length)))
            return false;

        // Need this for normalisation below and other uses.
        $safe_strlen = static::safeStrlen($str, $encoding);

        // Normalise `$length` when not specified - PHP 5.3 substr takes false as full length, PHP > 5.3 takes null.
        if (null === $length || false === $length)
            $length = $safe_strlen;

        // Normalise `$start` - various methods treat this differently.
        if ($start > $safe_strlen)
            return '';

        if ($start < 0 && -$start > $safe_strlen)
            $start = 0;

        // Allow for selective testings - "1" bit set tests grapheme_substr(), "2" preg_split('/\X/'), "4" mb_substr(), "8" substr().
        $test_safe_substr = getenv('PHP_CLI_TOOLS_TEST_SAFE_SUBSTR');

        // Assume UTF-8 if no encoding given - `grapheme_substr()` will return false (not null like `grapheme_strlen()`) if given non-UTF-8 string.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUseIcu() && false !== ($try = grapheme_substr($str, $start, $length))) {
            if (!$test_safe_substr || ($test_safe_substr & 1)) {
                return $is_width ? static::_safeSubstrEaw($try, $length) : $try;
            }
        }
        // Assume UTF-8 if no encoding given - `preg_split()` returns a one-element array if given non-UTF-8 string (PHP bug), so need to check `preg_last_error()`.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUsePcreX() && false !== ($try = preg_split('/(\X)/u', $str, $safe_strlen + 1,
                PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY)) && !preg_last_error()) {
            $try = implode('', array_slice($try, $start, $length));
            if (!$test_safe_substr || ($test_safe_substr & 2)) {
                return $is_width ? static::_safeSubstrEaw($try, $length) : $try;
            }
        }
        // Legacy encodings and old PHPs will reach here.
        if (function_exists('mb_substr') && ($encoding || function_exists('mb_detect_encoding'))) {
            if (!$encoding) {
                $encoding = mb_detect_encoding($str, null, true /*strict*/);
            }
            // Bug: not adjusting for combining chars.
            $try = $encoding ? mb_substr($str, $start, $length, $encoding) : mb_substr($str, $start, $length); // mbstring funcs can fail if given `$encoding` arg that evals to false.
            if ('UTF-8' === $encoding && $is_width) {
                $try = static::_safeSubstrEaw($try, $length);
            }
            if (!$test_safe_substr || ($test_safe_substr & 4)) {
                return $try;
            }
        }

        return substr($str, $start, $length);
    }

    /**
     * Safely extracts a substring from the given string considering East Asian Width characters.
     *
     * @param string $str    The input string from which to extract the substring.
     * @param int    $length The maximum length of the extracted substring in terms of characters.
     *
     * @return string The extracted substring.
     */
    public static function _safeSubstrEaw(string $str, int $length): string {
        // Set the East Asian Width regex.
        $eaw_regex = static::getUnicodeRegexes()[0];

        // If there are any East Asian double-width chars...
        if (preg_match($eaw_regex, $str)) {
            // Note that if the length ends in the middle of a double-width char, the char is excluded, not included.

            // See if it's all EAW.
            if (function_exists('mb_substr') && preg_match_all($eaw_regex, $str) === $length) {
                // Just halve the length so (rounded down to a minimum of 1).
                $str = mb_substr($str, 0, max(($length / 2), 1), 'UTF-8');
            } else {
                // Explode a string into an array of UTF-8 chars. Based on core `_mb_substr()` in "wp-includes/compat.php".
                $chars = preg_split('/([\x00-\x7f\xc2-\xf4][^\x00-\x7f\xc2-\xf4]*)/', $str, $length + 1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
                $cnt = min(count($chars), $length);

                // CHECK: Test this still works after simplifying variables.
                for($len = 0; $len < $cnt && $length > 0; $len++) {
                    $length -= preg_match($eaw_regex, $chars[$len]) ? 2 : 1;
                }
                // Round down to a minimum of 1.
                if ($length < 0 && $len > 1) {
                    $len--;
                }

                return implode('', array_slice($chars, 0, $len));
            }
        }

        return $str;
    }

    /**
     * An encoding-safe way of padding string length for display
     *
     * @param string      $string   The string to pad.
     * @param int         $length   The length to pad it to.
     * @param string|bool $encoding Optional. The encoding of the string. Default false.
     *
     * @return string
     */
    public static function safeStrPad(string $string, int $length, bool|string $encoding = false): string {
        $real_length = static::strWidth($string, $encoding);
        $diff = strlen($string) - $real_length;
        $length += $diff;

        return str_pad($string, $length);
    }

    /**
     * Get width of string, i.e. length in characters, taking into account multibyte and mark characters for UTF-8, and multibyte for non-UTF-8.
     *
     * @param string      $string   The string to check.
     * @param string|bool $encoding Optional. The encoding of the string. Default false.
     *
     * @return int  The string's width.
     */
    public static function strWidth(string $string, string|bool $encoding = false): int {
        // Set the East Asian Width and Mark regexes.
        [
            $eaw_regex,
            $m_regex,
        ] = static::getUnicodeRegexes();

        // Allow for selective testings - "1" bit set tests grapheme_strlen(), "2" preg_match_all('/\X/u'), "4" mb_strwidth(), "other" safe_strlen().
        $test_strWidth = getenv('PHP_CLI_TOOLS_TEST_STRWIDTH');

        // Assume UTF-8 if no encoding given - `grapheme_strlen()` will return null if given non-UTF-8 string.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUseIcu() && null !== ($width = grapheme_strlen($string))) {
            if (!$test_strWidth || ($test_strWidth & 1)) {
                return $width + preg_match_all($eaw_regex, $string);
            }
        }
        // Assume UTF-8 if no encoding given - `preg_match_all()` will return false if given non-UTF-8 string.
        if ((!$encoding || 'UTF-8' === $encoding) && static::canUsePcreX() && false !== ($width = preg_match_all('/\X/u', $string))) {
            if (!$test_strWidth || ($test_strWidth & 2)) {
                return $width + preg_match_all($eaw_regex, $string);
            }
        }
        // Legacy encodings and old PHPs will reach here.
        if (function_exists('mb_strwidth') && ($encoding || function_exists('mb_detect_encoding'))) {
            if (!$encoding) {
                $encoding = mb_detect_encoding($string, null, true /*strict*/);
            }
            $width = $encoding ? mb_strwidth($string, $encoding) : mb_strwidth($string); // mbstring funcs can fail if given `$encoding` arg that evals to false.
            if ('UTF-8' === $encoding) {
                // Subtract combining characters.
                $width -= preg_match_all($m_regex, $string);
            }
            if (!$test_strWidth || ($test_strWidth & 4)) {
                return $width;
            }
        }

        return static::safeStrlen($string, $encoding);
    }

    /**
     * Returns whether ICU is modern enough not to flake out.
     *
     * @return bool
     */
    public static function canUseIcu(): bool {
        static $can_use_icu = null;

        if (null === $can_use_icu) {
            // Choosing ICU 54, Unicode 7.0.
            $can_use_icu = defined('INTL_ICU_VERSION') && version_compare(INTL_ICU_VERSION, '54.1', '>=') && function_exists('grapheme_strlen') && function_exists('grapheme_substr');
        }

        return $can_use_icu;
    }

    /**
     * Returns whether PCRE Unicode extended grapheme cluster '\X' is available for use.
     *
     * @return bool
     */
    public static function canUsePcreX(): bool {
        static $can_use_pcre_x = null;

        if (null === $can_use_pcre_x) {
            // '\X' introduced (as Unicode extended grapheme cluster) in PCRE 8.32 - see https://vcs.pcre.org/pcre/code/tags/pcre-8.32/ChangeLog?view=markup line 53.
            // Older versions of PCRE were bundled with PHP <= 5.3.23 & <= 5.4.13.
            $pcre_version = substr(PCRE_VERSION, 0, strspn(PCRE_VERSION, '0123456789.')); // Remove any trailing date stuff.
            $can_use_pcre_x = version_compare($pcre_version, '8.32', '>=') && false !== @preg_match('/\X/u', '');
        }

        return $can_use_pcre_x;
    }

    /**
     * Retrieves predefined Unicode regular expressions for East Asian Width and Mark characters.
     *
     * This method returns an array containing two regular expression patterns:
     * 1. A regex pattern for East Asian Width (EAW) characters, which are considered as wide/fullwidth.
     * 2. A regex pattern for Mark characters, which include combining marks ("Mc"), enclosing marks ("Me"),
     *    and non-spacing marks ("Mn") that should be ignored for spacing purposes.
     *
     * These patterns are loaded from a predefined file generated from Unicode data.
     *
     * @return array An array where the first element is the East Asian Width regex pattern and
     *               the second element is the Mark characters' regex pattern.
     */
    public static function getUnicodeRegexes(): array {
        static $eaw_regex; // East Asian Width regex. Characters that count as 2 characters as they're "wide" or "fullwidth". See http://www.unicode.org/reports/tr11/tr11-19.html.
        static $m_regex;   // Mark characters' regex (Unicode property "M") - mark combining "Mc", mark enclosing "Me" and mark non-spacing "Mn" chars that should be ignored for spacing purposes.

        // Load both regexes generated from Unicode data.
        if (null === $eaw_regex) require __DIR__ . '/unicode/regex.php';

        return [
            $eaw_regex,
            $m_regex,
        ];
    }
}
