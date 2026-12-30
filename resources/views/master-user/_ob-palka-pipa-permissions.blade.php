<tr class="submodule-row" data-parent="aktivitas">
    <td class="submodule">
        <div class="flex items-center">
            <span class="text-sm mr-2 ml-4" aria-hidden="true">&boxur;&boxh;</span>
            <span>OB Palka/Pipa</span>
        </div>
    </td>
    @foreach(['view' => 'Lihat', 'create' => 'Input', 'update' => 'Edit', 'delete' => 'Hapus'] as $action => $label)
        <td data-label="{{ $label }}">
            <input type="checkbox" name="permissions[ob-palka-pipa][{{ $action }}]" value="1" class="permission-checkbox"
                   aria-label="{{ $label }} OB Palka/Pipa"
                   @checked(session()->hasOldInput() ? old("permissions.ob-palka-pipa.$action", false) : ($userMatrixPermissions['ob-palka-pipa'][$action] ?? false))>
        </td>
    @endforeach
    <td class="empty-cell"></td>
    <td class="empty-cell"></td>
    <td class="empty-cell"></td>
</tr>
