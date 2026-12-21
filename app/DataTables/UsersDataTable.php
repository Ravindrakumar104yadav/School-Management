<?php

namespace App\DataTables;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class UsersDataTable extends DataTable
{
    protected array $actions = [];

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->setRowId('id')
            ->addColumn('role', fn (User $user): string => $user->roles->pluck('name')->join(', ') ?: 'No role')
            ->addColumn('status_label', fn (User $user): string => $user->is_active ? 'Active' : 'Inactive')
            ->editColumn('created_at', fn (User $user): string => $user->created_at?->format('Y-m-d') ?? '')
            ->addColumn('actions', fn (User $user): string => $this->userActions($user))
            ->rawColumns(['actions']);
    }

    public function query(User $model): QueryBuilder
    {
        $users = $model->newQuery()->with('roles');
        $role = request()->query('role');
        $status = request()->query('status');

        if (is_string($role) && $role !== '') {
            $users->role($role);
        }

        if ($status === 'active' || $status === 'inactive') {
            $users->where('is_active', $status === 'active');
        }

        return $users;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('users-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(0);
    }

    public function getColumns(): array
    {
        return [
            Column::make('name')->title('Name'),
            Column::make('email')->title('Email'),
            Column::make('role')->title('Role')->searchable(false)->orderable(false),
            Column::make('status_label')->name('is_active')->title('Status')->searchable(false),
            Column::make('created_at')->title('Created')->searchable(false),
            Column::computed('actions')->title('Actions')->searchable(false)->orderable(false),
        ];
    }

    protected function filename(): string
    {
        return 'Users_'.date('YmdHis');
    }

    private function userActions(User $user): string
    {
        $actions = sprintf(
            '<a class="font-semibold text-slate-700 hover:underline" href="%s">Details</a>',
            e(route('admin.users.show', $user)),
        );

        if (auth()->user()->can('users.update')) {
            $actions .= sprintf(
                ' <a class="font-semibold text-indigo-700 hover:underline" href="%s">Edit</a>',
                e(route('admin.users.edit', $user)),
            );
        }

        if (auth()->user()->can('users.delete')) {
            $actions .= sprintf(
                ' <form class="inline" method="POST" action="%s" onsubmit="return confirm(\'Delete this account?\')">'
                    . '<input type="hidden" name="_token" value="%s">'
                    . '<input type="hidden" name="_method" value="DELETE">'
                    . '<button class="font-semibold text-red-700 hover:underline">Delete</button></form>',
                e(route('admin.users.destroy', $user)),
                e(csrf_token()),
            );
        }

        return '<div class="flex items-center gap-3">'.$actions.'</div>';
    }
}
