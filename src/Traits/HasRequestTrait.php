<?php

namespace Nip\Form\Traits;

use Nip\Form\Symfony\Extension\RequestHandler;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lets a form read a Symfony request object instead of $_POST and $_GET.
 *
 * @package Nip\Form\Traits
 */
trait HasRequestTrait
{
    private $httpRequest = null;

    /**
     * execute(), submited() and validate() read this request instead of $_POST and $_GET.
     *
     * @param Request|null $request a Symfony request, or the request of a bytic controller
     * @return $this
     */
    public function setRequest($request)
    {
        $this->httpRequest = RequestHandler::unwrap($request);

        return $this;
    }

    /**
     * Submits the form if the request has its method and at least one of its fields, as Symfony forms do.
     * It does not call process().
     *
     * @param Request|null $request $_POST or $_GET is read when there is none
     * @return $this
     */
    public function handleRequest($request = null)
    {
        $this->initializeIfNotInitialized();
        if ($request !== null) {
            $this->setRequest($request);
        }

        $method = strtoupper($this->getAttrib('method') ?: 'get');
        $current = $this->httpRequest ? $this->httpRequest->getMethod() : ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method !== strtoupper($current)) {
            return $this;
        }

        $values = $this->getSubmittedValues();
        $files = $this->getUploadedFiles();
        foreach ($this->getElements() as $name => $element) {
            $key = explode('[', $name)[0];
            if (isset($values[$key]) || isset($files[$key])) {
                return $this->submit($values, $method !== 'PATCH');
            }
        }

        return $this;
    }

    /**
     * Adds the uploaded files of a field to its submitted value. Symfony's FileType needs them.
     *
     * @internal
     * @param string $name
     * @param mixed $value
     * @return mixed
     */
    public function withUploadedFiles($name, $value)
    {
        $files = $this->getValueByElementName($this->getUploadedFiles(), str_replace('[]', '', $name));
        if (!$files) {
            return $value;
        }

        return is_array($value) && is_array($files) ? array_replace_recursive($value, $files) : $files;
    }

    private function getSubmittedValues(): array
    {
        $method = $this->getAttrib('method');
        if ($this->httpRequest === null) {
            return $method == 'post' ? $_POST : $_GET;
        }

        return in_array($method, [null, 'get'], true)
            ? $this->httpRequest->query->all()
            : $this->httpRequest->request->all();
    }

    private function getUploadedFiles(): array
    {
        if ($this->httpRequest !== null) {
            return $this->httpRequest->files->all();
        }

        return $_FILES && class_exists(Request::class) ? Request::createFromGlobals()->files->all() : [];
    }
}
