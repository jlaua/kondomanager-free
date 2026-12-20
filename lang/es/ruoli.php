<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

return [

    'success_create_role'          => "El nuevo rol se ha creado correctamente.",
    'error_create_role'            => "Se ha producido un error al crear el nuevo rol.",
    'success_update_role'          => "El rol se ha actualizado correctamente.",
    'error_update_role'            => "Se ha producido un error al actualizar el rol.",
    'success_delete_role'          => "El rol se ha eliminado correctamente.",
    'error_delete_role'            => "Se ha producido un error al eliminar el rol.",
    'role_not_found'               => 'Rol no encontrado.',
    'cannot_edit_default_role'     => 'No se puede editar el rol predeterminado ":role".',
    'cannot_delete_default_role'   => 'No se puede eliminar el rol predeterminado ":role".',
    'cannot_delete_registration_role' => 'El rol «:role» es el rol predeterminado para nuevos usuarios: para eliminarlo, elige primero otro en la configuración general.',
    'registration_role_dialog_title' => 'El rol predeterminado para nuevos usuarios no se puede eliminar',
    'registration_role_dialog_close' => 'Entendido',
    'default_role_not_found'       => 'No se encontró el rol predeterminado.',
    'success_delete_with_reassign' => 'Rol eliminado. Usuarios que se quedaron sin rol y pasaron al rol :default_role: :count.',
];