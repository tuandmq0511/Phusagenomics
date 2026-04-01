<div class="filter-wrapper mb-3">
    <div class="row">
        <div class="col-md-3">
            <select class="form-control" onchange="filterSettings()">
                <option value="">Tất cả trạng thái</option>
                <option value="active">Đang hoạt động</option>
                <option value="inactive">Không hoạt động</option>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-control" onchange="filterByType()">
                <option value="">Tất cả kiểu dữ liệu</option>
                <option value="string">String</option>
                <option value="number">Number</option>
                <option value="boolean">Boolean</option>
                <option value="json">JSON</option>
            </select>
        </div>
        <div class="col-md-4">
            <input type="text" 
                   class="form-control" 
                   placeholder="Tìm kiếm theo tên cấu hình..."
                   onkeyup="searchSettings(this.value)">
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary btn-block" onclick="refreshTable()">
                <i class="fa fa-refresh"></i> Làm mới
            </button>
        </div>
    </div>
</div>

<script>
function filterSettings() {
    // Implementation for filtering by status
    console.log('Filter by status');
}

function filterByType() {
    // Implementation for filtering by type
    console.log('Filter by type');
}

function searchSettings(keyword) {
    // Implementation for searching
    console.log('Search:', keyword);
}

function refreshTable() {
    location.reload();
}
</script>

