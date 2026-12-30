<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Extension;

use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationRequestHandler;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\NativeRequestHandler;
use Symfony\Component\Form\RequestHandlerInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;

/**
 * Uses the handler of Symfony that fits: the one for request objects or the one for $_POST.
 */
class RequestHandler implements RequestHandlerInterface
{
    private RequestHandlerInterface $native;

    private ?RequestHandlerInterface $httpFoundation;

    public function __construct()
    {
        $this->native = new NativeRequestHandler();
        $this->httpFoundation = class_exists(Request::class) ? new HttpFoundationRequestHandler() : null;
    }

    public function handleRequest(FormInterface $form, mixed $request = null): void
    {
        $request = self::unwrap($request);
        $this->handler($request instanceof Request)->handleRequest($form, $request);
    }

    /**
     * The request of bytic controllers is a PSR-7 request that holds the one of Symfony.
     */
    public static function unwrap(mixed $request): mixed
    {
        return is_object($request) && !$request instanceof Request && method_exists($request, 'getSymfonyRequest')
            ? $request->getSymfonyRequest()
            : $request;
    }

    public function isFileUpload(mixed $data): bool
    {
        return $this->handler($data instanceof File)->isFileUpload($data);
    }

    /**
     * FileType calls this one when it exists.
     */
    public function getUploadFileError(mixed $data): ?int
    {
        $handler = $this->handler($data instanceof File);

        return method_exists($handler, 'getUploadFileError') ? $handler->getUploadFileError($data) : null;
    }

    private function handler(bool $isObject): RequestHandlerInterface
    {
        return $isObject && $this->httpFoundation !== null ? $this->httpFoundation : $this->native;
    }
}
