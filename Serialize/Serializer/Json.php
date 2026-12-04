<?php

namespace Merlin\JsonFix\Serialize\Serializer;

class Json extends \Magento\Framework\Serialize\Serializer\Json
{
    public function serialize($data)
    {
        $result = json_encode($this->utf8ize($data));

        if (false === $result) {
            throw new \InvalidArgumentException(
                "Unable to serialize value. Error: " . json_last_error_msg()
            );
        }

        return $result;
    }

    public function unserialize($string)
    {
        /*
         * PHP 8.1+ deprecates json_decode(NULL).
         * Magento converts deprecations into exceptions, which is why
         * inventory:reservation:list-inconsistencies is failing.
         *
         * Returning [] for NULL/empty values is the safest Magento-compatible
         * behaviour here, especially for metadata/additional data fields.
         */
        if ($string === null || $string === '') {
            return [];
        }

        /*
         * If something already passes an array/object through this serializer,
         * do not force it through json_decode().
         */
        if (!is_string($string)) {
            return $string;
        }

        $result = json_decode($string, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            /*
             * Some legacy Magento/third-party data may still be stored as
             * PHP-serialized values instead of JSON.
             */
            $unserialized = @unserialize($string, ['allowed_classes' => false]);

            if ($unserialized !== false || $string === 'b:0;') {
                return $unserialized;
            }

            throw new \InvalidArgumentException(
                'Unable to unserialize value. Error: ' . json_last_error_msg()
            );
        }

        return $result;
    }

    public function utf8ize($mixed)
    {
        if (is_array($mixed)) {
            foreach ($mixed as $key => $value) {
                $mixed[$key] = $this->utf8ize($value);
            }
        } elseif (is_string($mixed)) {
            return mb_convert_encoding($mixed, "UTF-8", "UTF-8");
        }

        return $mixed;
    }
}
