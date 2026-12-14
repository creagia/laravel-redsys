<?php

namespace Creagia\LaravelRedsys\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LocalGatewayNotAvailable extends NotFoundHttpException
{
    public static function make(): self
    {
        return new self('Local Gateway is only available when both the app and the Redsys environments are local. Update your .env file.');
    }
}
