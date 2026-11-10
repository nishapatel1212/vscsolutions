@extends('layouts.portal')

@section('title', 'Profile')

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">My Profile</h1>
    <p class="portal-page-subtitle">Update your contact details or change your password.</p>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fas fa-user"></i>Contact Details</h2>
            </div>

            <form method="POST" action="{{ route('portal.profile.update') }}" data-portal-form>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" class="form-control" value="{{ $customer->name }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="{{ $customer->email }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $customer->phone) }}">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $customer->address) }}">
                    @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-portal-primary" data-portal-submit data-loading-text="Saving…">Save Changes</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="portal-card">
            <div class="portal-card-header">
                <h2><i class="fas fa-lock"></i>Change Password</h2>
            </div>

            <form method="POST" action="{{ route('portal.profile.password') }}" data-portal-form>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <div class="portal-password-field">
                        <input type="password" id="portal-current-password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-current-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                    @error('current_password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <div class="portal-password-field">
                        <input type="password" id="portal-new-password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-new-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="mb-2">
                    <label class="form-label">Confirm New Password</label>
                    <div class="portal-password-field">
                        <input type="password" id="portal-new-password-confirmation" name="password_confirmation" class="form-control" required>
                        <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-new-password-confirmation" aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div id="portal-password-match-hint" class="text-danger mb-3" style="font-size: 12.5px;"></div>
                <button type="submit" class="btn btn-portal-primary" data-portal-submit data-loading-text="Updating…">Update Password</button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/portal/pages/profile.js') }}"></script>
@endpush
