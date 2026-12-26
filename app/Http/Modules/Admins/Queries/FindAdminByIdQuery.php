<?php

namespace App\Http\Modules\Admins\Queries;

use App\Models\Admin;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindAdminByIdQuery
{
    /**
     * The admin with this id, or a 404 response.
     */
    public function execute(string $id): Admin
    {
        $admin = Admin::find($id);

        if (! $admin) {
            throw new NotFoundHttpException(__('Admin not found.'));
        }

        return $admin;
    }
}
