<?php

namespace App\Repositories\Behaviors;

use A17\Twill\Models\Contracts\TwillModelContract;
use App\Libraries\SchemaOrg\JsonLdTemplate;

trait HandleMetaJsonLd
{
    /**
     * Prefill the custom JSON-LD textarea with the generated entity when no
     * custom value is saved, and expose the toggle's initial state.
     */
    protected function getFormFieldsWithJsonLd(TwillModelContract $object, array $fields): array
    {
        if (!$object->isFillable('meta_json_ld') || !JsonLdTemplate::canEdit()) {
            return $fields;
        }

        if (blank($fields['meta_json_ld'] ?? null)) {
            $saved = $object->meta_json_ld ?? null;

            if (filled($saved)) {
                $fields['meta_json_ld'] = $saved;
            } else {
                $template = JsonLdTemplate::forModel($object);

                if ($template !== null) {
                    $fields['meta_json_ld'] = $template;
                }
            }
        }

        $fields['meta_json_ld_enabled'] = filled($object->meta_json_ld ?? null);

        return $fields;
    }

    /**
     * Only persist meta_json_ld when the toggle is enabled; otherwise clear it.
     * When neither the toggle nor the field is submitted, leave the existing
     * value untouched. Roles that cannot edit never submit the field.
     */
    protected function prepareFieldsBeforeSaveWithJsonLd(TwillModelContract $object, array $fields): array
    {
        if (!$object->isFillable('meta_json_ld') || !JsonLdTemplate::canEdit()) {
            unset($fields['meta_json_ld_enabled'], $fields['meta_json_ld']);

            return $fields;
        }

        if (!array_key_exists('meta_json_ld_enabled', $fields) && !array_key_exists('meta_json_ld', $fields)) {
            return $fields;
        }

        $enabled = $fields['meta_json_ld_enabled'] ?? null;
        unset($fields['meta_json_ld_enabled']);

        $isEnabled = is_bool($enabled)
            ? $enabled
            : in_array($enabled, [1, '1', 'true', 'on', 'yes'], true);

        if (!$isEnabled) {
            $fields['meta_json_ld'] = null;
        }

        return $fields;
    }
}
