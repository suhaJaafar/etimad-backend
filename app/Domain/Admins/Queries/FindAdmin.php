<?php

namespace App\Domain\Admins\Queries;

use App\Models\Admin;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindAdmin
{
    /**
     * The admin with this id, or a 404 response.
     */
    public function handle(string $id): Admin
    {
        $admin = Admin::find($id);

        if (! $admin) {
            throw new NotFoundHttpException(__('Admin not found.'));
        }

        return $admin;
    }
}
