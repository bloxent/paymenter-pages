@include('bxpages::admin.look')
<div class="bxa" style="justify-items: center"><img src="{{ $picture }}" alt="QR code" style="width: 100%; max-width: 18rem; border-radius: .75rem; background: #fff"><a class="bxa-link" href="{{ $picture }}" download="{{ $name }}.svg">Save the picture</a></div>
