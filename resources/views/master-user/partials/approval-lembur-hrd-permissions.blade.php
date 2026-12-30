<tr class="submodule-row" data-parent="approval">
    <td class="submodule">
        <div class="flex items-center gap-2">
            <i class="fas fa-user-check text-blue-600" aria-hidden="true"></i>
            <span>Approval Lembur HRD</span>
        </div>
        <p class="mt-1 text-xs font-normal text-gray-500">Lihat absensi lembur dan berikan keputusan HRD.</p>
    </td>
    <td><input type="checkbox" name="permissions[approval-lembur-hrd][view]" value="1" class="permission-checkbox" aria-label="Lihat Approval Lembur HRD" @checked($userMatrixPermissions['approval-lembur-hrd']['view'] ?? false)></td>
    <td class="empty-cell"></td>
    <td class="empty-cell"></td>
    <td class="empty-cell"></td>
    <td><input type="checkbox" name="permissions[approval-lembur-hrd][approve]" value="1" class="permission-checkbox" aria-label="Setujui atau tolak lembur HRD" @checked($userMatrixPermissions['approval-lembur-hrd']['approve'] ?? false)></td>
    <td class="empty-cell"></td>
    <td class="empty-cell"></td>
</tr>
