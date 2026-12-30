<?php

namespace Nip\Form\Traits;

/**
 * Trait DataProcessingTrait
 * @package Nip\Form\Traits
 */
trait DataProcessingTrait
{
    /**
     * @param $request
     */
    protected function getDataFromRequest($request)
    {
        $elements = $this->getElements();
        if (is_array($elements)) {
            foreach ($elements as $name => $element) {
                $this->getElementDataFromRequest($element, $name, $request);
            }
        }
    }

    /**
     * @param \Nip\Form\Elements\AbstractElement $element
     * @param string $name
     * @param array $request
     */
    private function getElementDataFromRequest($element, $name, $request)
    {
        if ($element->isGroup() && $element->isRequestArray()) {
            $name = str_replace('[]', '', $name);

            if (isset($request[$name])) {
                $data = is_array($request[$name]) ? $request[$name] : [$request[$name]];
                $element->getData($data, 'request');
            }

            return;
        }

        $element->getData($this->getValueByElementName($request, $name), 'request');
    }

    /**
     * Finds the value of an element in an array, also for names such as address[city].
     *
     * @param array $data
     * @param string $name
     * @return mixed|null
     */
    private function getValueByElementName($data, $name)
    {
        if (!strpos($name, '[') || !strpos($name, ']')) {
            return isset($data[$name]) ? $data[$name] : null;
        }

        $arrayPrimary = substr($name, 0, strpos($name, '['));
        preg_match_all('/\[([^\]]*)\]/', substr($name, strlen($arrayPrimary)), $matches, PREG_PATTERN_ORDER);
        $value = isset($data[$arrayPrimary]) ? $data[$arrayPrimary] : null;
        foreach ($matches[1] as $dimension) {
            $value = isset($value[$dimension]) ? $value[$dimension] : null;
        }

        return $value;
    }

    /**
     * @return array
     */
    public function getData()
    {
        $data = [];
        $elements = $this->getElements();
        if (is_array($elements)) {
            foreach ($elements as $element) {
                $name = $element->getName();
                if ($element->isGroup() && $element->isRequestArray()) {
                    $name = str_replace('[]', '', $name);
                    $data[$name][] = $element->getValue();
                    continue;
                }

                if (strpos($name, '[]')) {
                    $arrayPrimary = substr($name, 0, strpos($name, '['));
                    $data[$arrayPrimary][] = $element->getValue();
                    continue;
                }

                if (strpos($name, '[') && strpos($name, ']')) {
                    $arrayPrimary = substr($name, 0, strpos($name, '['));
                    $arrayKeys = str_replace($arrayPrimary, '', $name);

                    preg_match_all('/\[([^\]]*)\]/', $arrayKeys, $arr_matches, PREG_PATTERN_ORDER);

                    $dataArray = $element->getValue();
                    foreach ($arr_matches[1] as $dimension) {
                        $dataArray = [$dimension => $dataArray];
                    }

                    $data[$arrayPrimary] = (isset($data[$arrayPrimary]))
                        ? array_merge($data[$arrayPrimary], $dataArray)
                        : $dataArray;
                    continue;
                }
                $data[$name] = $element->getValue();
            }
        }

        return $data;
    }
}
