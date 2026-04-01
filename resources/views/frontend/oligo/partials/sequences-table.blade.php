@if(isset($sequences) && count($sequences) > 0)
<div class="sequences-table-container" style="margin-top: 15px;">
    <h5 style="color: #333; margin-bottom: 15px;">
        <i class="fas fa-dna"></i> Chi tiết trình tự Oligo
    </h5>
    
    <div class="table-responsive">
        <table class="table table-striped table-hover" style="font-size: 14px;">
            <thead class="table-dark">
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 15%;">Tên trình tự</th>
                    <th style="width: 25%;">Trình tự</th>
                    <th style="width: 8%;">Độ dài</th>
                    <th style="width: 10%;">Loại Oligo</th>
                    <th style="width: 10%;">Dạng Oligo</th>
                    <th style="width: 12%;">Giá đơn vị</th>
                    <th style="width: 12%;">Phụ phí</th>
                    <th style="width: 13%;">Tổng tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sequences as $index => $sequence)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $sequence['name'] ?? 'N/A' }}</strong>
                    </td>
                    <td>
                        <div style="font-family: 'Courier New', monospace; background: #f8f9fa; padding: 8px; border-radius: 4px; word-break: break-all; font-size: 12px;">
                            {{ $sequence['sequence'] ?? 'N/A' }}
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-info">{{ $sequence['length'] ?? 0 }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-secondary">{{ $sequence['oligo_type'] ?? 'N/A' }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-primary">{{ $sequence['oligo_form'] ?? 'N/A' }}</span>
                    </td>
                    <td class="text-right">
                        <span style="color: #28a745; font-weight: bold;">
                            {{ number_format($sequence['unit_price'] ?? 0) }}₫
                        </span>
                    </td>
                    <td class="text-right">
                        <span style="color: #ffc107; font-weight: bold;">
                            {{ number_format($sequence['surcharge'] ?? 0) }}₫
                        </span>
                    </td>
                    <td class="text-right">
                        <span style="color: #dc3545; font-weight: bold;">
                            {{ number_format($sequence['total_price'] ?? 0) }}₫
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <div class="sequences-summary" style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
        <div class="row">
            <div class="col-md-6">
                <strong>Tổng số trình tự: {{ count($sequences) }}</strong>
            </div>
            <div class="col-md-6 text-right">
                <strong style="color: #dc3545; font-size: 16px;">
                    Tổng tiền: {{ number_format(collect($sequences)->sum('total_price')) }}₫
                </strong>
            </div>
        </div>
    </div>
</div>
@else
<div class="alert alert-info" style="margin-top: 15px;">
    <i class="fas fa-info-circle"></i> Không có trình tự oligo nào được tìm thấy.
</div>
@endif
