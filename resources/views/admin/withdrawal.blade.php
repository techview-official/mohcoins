@extends('admin.layouts.master')

@section('title', 'Manage Withdrawals')

@push('style')
    <link rel="stylesheet" href="{{ asset('css/admin/withdrawal_request_style.css') }}">
@endpush

@section('content')
<div class="admin-container">
    <h1>Withdrawal Requests</h1>

    <div class="glass-table-wrapper">
        @if($withdrawals->isEmpty())
            <div class="empty-state">No pending withdrawal requests.</div>
        @else
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Currency</th>
                    <th>Network</th>
                    <th>Amount (USDT)</th>
                    <th>Wallet Address</th>
                    <th>USD Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($withdrawals as $item)
                <tr id="row-{{ $item->id }}">
                    <td>{{ $item->user->name ?? 'Unknown User' }}</td>
                    <td>{{ $item->currency }}</td>
                    <td>{{ $item->network }}</td>
                    <td style="color: #facc15; font-weight: bold;">
                        {{ number_format($item->crypto_amount, 8) }}
                    </td>
                    <td style="font-size: 12px; color: #cbd5e1;">
                        {{ $item->wallet_address }}
                    </td>
                    <td style="color: #cbd5e1;">
                        {{ number_format($item->usd_amount, 2) }} USDT
                    </td>
                    <td>
                        @if($item->status === 'pending')
                            <button class="btn btn-approve" onclick="processWithdraw({{ $item->id }}, 'approve')">Approve</button>
                        
                            <button class="btn btn-reject" onclick="processWithdraw({{ $item->id }}, 'reject')">Reject</button>
                        @else
                            <input type="text" id="txid-{{ $item->id }}" placeholder="Enter TXID" class="txid-input">
                            <button class="btn btn-approve" onclick="markWithdrawPaid({{ $item->id }})">Mark as Paid</button>
                        @endif  
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>


    <div id="withdrawActionModal" class="withdraw-modal-overlay" style="display: none;">
        <div class="withdraw-modal">
            <h3 id="withdrawModalTitle">Confirm Withdrawal</h3>
            <p id="withdrawModalMessage"></p>
            <div id="rejectionReasonBox" style="display: none;">
                <textarea id="withdrawRejectionReason" placeholder="Enter rejection reason..."></textarea>
            </div>

            <div class="withdraw-modal-actions">
                <button type="button" onclick="closeWithdrawModal()">Cancel</button>
                <button type="button" id="confirmWithdrawAction" onclick="confirmWithdrawAction()">Confirm</button>
            </div>
        </div>
    </div>


</div>
@endsection

@push('script')
<script>
    let selectedWithdrawalId = null;
    let selectedWithdrawalAction = null;

    function processWithdraw(id, action) {
        selectedWithdrawalId = id;
        selectedWithdrawalAction = action;

        const isReject = action === 'reject';

        document.getElementById('withdrawModalTitle').textContent = isReject ? 'Reject Withdrawal' : 'Approve Withdrawal';
        document.getElementById('withdrawModalMessage').textContent = isReject ? 'Enter a reason for rejecting this withdrawal.'
            : 'Are your sure you want to approve this withdrawal?';

        document.getElementById('rejectionReasonBox').style.display = isReject ? 'block' : 'none';
        document.getElementById('withdrawRejectionReason').value = '';
        document.getElementById('withdrawActionModal').style.display = 'flex';
    }
    function closeWithdrawModal() {
        document.getElementById('withdrawActionModal').style.display = 'none';
        document.getElementById('confirmWithdrawAction').disabled = false;
        document.getElementById('withdrawRejectionReason').value = '';
        selectedWithdrawalId = null;
        selectedWithdrawalAction = null;
    }

    function confirmWithdrawAction() {
        const id = selectedWithdrawalId;
        const action = selectedWithdrawalAction;

        if (!id || !action) return;

        const confirmButton = document.getElementById('confirmWithdrawAction');
        confirmButton.disabled = true;

        const data = {
            _token: '{{ csrf_token() }}'
        };
        if (action === 'reject') {
            const reason = document.getElementById('withdrawRejectionReason').value.trim();

            if (!reason) {
                showNotification('Rejection reason is required.', 'error');
                confirmButton.disabled = false;
                return;
            }
            data.rejection_reason = reason;
        }
        const url = action === 'approve' ? '{{ route("admin.withdrawals.approve", ":id") }}'.replace(':id', id)
            : '{{ route("admin.withdrawals.reject", ":id") }}'.replace(':id', id);

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function(response) {
                closeWithdrawModal();

                if(response.status === 'success') {
                    showNotification(response.message, 'success');
                    $('#row-' + id).fadeOut(500, function() {
                        $(this).remove();
                    });
                } else {
                    confirmButton.disabled = false;
                    showNotification(response.message, 'error');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'An error occurred.';
                showNotification(message, 'error');
            }
        });
    }

    function markWithdrawPaid(id) {
        const input = document.getElementById('txid-' + id);
        const transactionHash = input ? input.value.trim() : '';
        
        if (!transactionHash) {
            showNotification('Transaction hash is required.', 'error');
            return;
        }
        $.ajax({
            url: '{{ route("admin.withdrawals.paid", ":id") }}'.replace(':id', id),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                transaction_hash: transactionHash
            },
            success: function(response) {
                showNotification(response.message, 'success');

                if (response.status === 'success') {
                    $('#row-' + id).fadeOut(500, function () {
                        $(this).remove();
                    });
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'An error occured.';
                showNotification(message, 'error');
            }
        });
    }
</script>
@endpush