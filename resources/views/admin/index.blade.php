@extends('layouts.app')

@section('content')
    <div class="container">
        <h2>Manage User Roles & Permissions</h2>

        <table class="table table-striped">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Direct Permissions</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>

                        <td>
                            @if ($user->role)
                                <span>{{ $user->role->name }}</span>
                            @else
                                <span>No role assigned</span>
                            @endif
                        </td>

                        <td>
                            <ul>
                                @foreach ($user->permissions as $permission)
                                    <li>{{ $permission->name }}</li>
                                @endforeach
                            </ul>
                        </td>

                        <td>
                            @if (!$user->role || $user->role->name !== 'super-admin')
                                <form action="{{ route('admin.deleteUser', $user->id) }}" method="POST"
                                    style="display:inline;" class="delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Assign Role and Permissions</h3>

        <form action="{{ route('admin.assign') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="user">Select User</label>

                <select name="user_id" id="user" class="form-control" required>
                    <option value="">Select a User</option>

                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="role_id">Select Role</label>

                <select name="role_id" id="role_id" class="form-control" required>
                    <option value="">Select a Role</option>

                    @foreach ($roleDropdown as $id => $role)
                        <option value="{{ $id }}">{{ $role }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="permissions">Select Direct Permissions</label>

                <select name="permissions[]" id="permissions" class="form-control" multiple>
                    @foreach ($permissionDropdown as $id => $permission)
                        <option value="{{ $id }}">{{ $permission }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-success" style="margin-top:10px">
                Assign Role and Permissions
            </button>
        </form>
    </div>

@section('scripts')
    <script type="text/javascript">
        document.querySelectorAll('.delete-form').forEach(function(form) {
            form.addEventListener('submit', function(event) {
                event.preventDefault();

                if (confirm("Are you sure you want to delete this user?")) {
                    form.submit();
                }
            });
        });
    </script>
@endsection
@endsection
