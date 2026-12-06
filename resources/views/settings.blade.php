@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="Church Settings" icon="ri-settings-3-line" subtitle="The name and logo shown on this site and sent to the apps." />

    @include('layouts.inc.flash')

    <div class="row"><div class="col-xl-7">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
            <x-cb.card title="Church" icon="ri-church-line">
                <div class="mb-3"><label class="form-label">Church name</label><input name="church_name" class="form-control" value="{{ old('church_name', $churchName) }}" required maxlength="120"></div>
                <div class="mb-3">
                    <label class="form-label">Logo <span class="small text-muted">(PNG or JPG, up to 2 MB)</span></label>
                    @if($logo)<div class="mb-2"><img src="{{ $logo }}" alt="" style="height:64px;border-radius:10px"></div>@endif
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    @if($logo)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo"><label class="form-check-label" for="rmLogo">Remove the logo</label></div>@endif
                </div>
                <button class="btn btn-primary"><i class="ri-save-line me-1"></i>Save</button>
            </x-cb.card>
        </form>
    </div></div>

</div></div></div>
@endsection
