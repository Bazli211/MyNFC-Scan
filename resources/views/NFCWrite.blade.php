@extends('layouts.police')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="mb-4 text-center">Write NFC Sticker</h2>

            <form id="nfc-sticker-form" action="{{ route('nfc.write.verify') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="sticker_id">Approved Sticker ID</label>
                    <input type="text" id="sticker_id" name="sticker_id" class="form-control" maxlength="50" required>
                </div>

                <div class="text-center mt-3">
                    <button type="submit" class="btn btn-secondary">Check Sticker</button>
                    <button id="writeNFC" type="button" class="btn btn-success" disabled>Write to NFC</button>
                </div>
            </form>

            <div class="mt-4 alert alert-info" id="status" role="status" hidden></div>
        </div>
    </div>
</div>

<script src="{{ asset('js/nfc_write.js') }}" defer></script>
@endsection
