<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Resources\User;

use App\Http\Resources\PermissionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                        => $this->id,
            'name'                      => $this->name,
            'email'                     => $this->email,
            'suspended_at'              => $this->suspended_at,
            'email_verified_at'         => $this->email_verified_at,
            'roles'                     => $this->getRoleNames(),
            'permissions'               => $this->getAllPermissions()->pluck('name'),
            'is_read_only_demo'         => $this->isReadOnlyDemo(),
            'restricted_condominio_id'  => $this->restrictedCondominioId(),
            'restricted_condominio_name' => $this->restricted_condominio_id
                ? $this->restrictedCondominio?->nome
                : null,
            'privacy_accepted_at'       => $this->privacy_accepted_at?->toIso8601String(),
            'privacy_version'           => $this->privacy_version,
            'needs_privacy_consent'     => ! $this->isReadOnlyDemo()
                && ($this->privacy_accepted_at === null || $this->privacy_version !== \App\Http\Controllers\Legal\PrivacyController::CURRENT_VERSION),
        ];
    }
}
