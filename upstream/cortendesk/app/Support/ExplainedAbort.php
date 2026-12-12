<?php

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A refusal whose page says why. The error page of the brand shows the sentence
 * under the heading of the status; an answer that is not a page (the JSON of the
 * API) gets the sentence as its message, as with any refusal.
 *
 * Only this class lends its sentence to a page: the sentence the framework
 * writes into a refused form (the token of a form that grew old) is English
 * whatever the language of the page, and is left to the lines of the status.
 */
final class ExplainedAbort extends HttpException
{
    public function __construct(int $status, string $sentence)
    {
        parent::__construct($status, $sentence);
    }

    public function sentence(): string
    {
        return (string) $this->getMessage();
    }
}
