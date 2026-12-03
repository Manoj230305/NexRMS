@extends('layouts.admin')

@php $isEdit = (bool) $property; @endphp

@section('title', ($isEdit ? 'Edit Property' : 'Add Property') . ' — RentNest Admin Portal')
@section('page', 'properties')
@section('page_title', $isEdit ? 'Edit Property' : 'Add Property')
@section('breadcrumb', 'RentNest / Property Management / ' . ($isEdit ? 'Edit' : 'Add'))

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $isEdit ? 'Edit Property: ' . $property->name : 'Add New Property' }}</h2>
    <p>{{ $isEdit ? 'Update property specifications, pricing, amenities, and availability status.' : 'Enter property specifications, rent pricing, amenities, and upload preview images.' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Back to Properties</a>
  </div>
</div>

<section class="card form-card">
  <div class="card-body">
    <form
      method="POST"
      action="{{ $isEdit ? route('admin.properties.update', $property) : route('admin.properties.store') }}"
      enctype="multipart/form-data"
      id="propertyForm"
      novalidate
    >
      @csrf
      @if($isEdit)
        @method('PUT')
      @endif

      <div class="form-grid">
        <div class="form-group">
          <label for="propName" class="form-label">Property Name <span class="required-star">*</span></label>
          <input type="text" id="propName" name="name" value="{{ old('name', $property?->name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Modern 2 BHK Apartment" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propType" class="form-label">Property Type <span class="required-star">*</span></label>
          <select id="propType" name="type" class="form-control @error('type') is-invalid @enderror" required>
            <option value="">Select property type...</option>
            @foreach($types as $type)
              <option value="{{ $type }}" @selected(old('type', $property?->type) === $type)>{{ $type }}</option>
            @endforeach
          </select>
          @error('type')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propLocation" class="form-label">Location (Area &amp; City) <span class="required-star">*</span></label>
          <input type="text" id="propLocation" name="location" value="{{ old('location', $property?->location) }}" class="form-control @error('location') is-invalid @enderror" placeholder="e.g. Anna Nagar, Madurai" required />
          @error('location')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propStatus" class="form-label">Availability Status <span class="required-star">*</span></label>
          <select id="propStatus" name="status" class="form-control @error('status') is-invalid @enderror" required>
            <option value="Available" @selected(old('status', $property?->status ?? 'Available') === 'Available')>Available</option>
            <option value="Rented" @selected(old('status', $property?->status) === 'Rented')>Rented</option>
          </select>
          @error('status')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group full-width">
          <label for="propAddress" class="form-label">Full Address <span class="required-star">*</span></label>
          <input type="text" id="propAddress" name="address" value="{{ old('address', $property?->address) }}" class="form-control @error('address') is-invalid @enderror" placeholder="Flat/House No., Street Name, Locality, City &amp; PIN" required />
          @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propBedrooms" class="form-label">Bedrooms <span class="required-star">*</span></label>
          <input type="number" id="propBedrooms" name="bedrooms" value="{{ old('bedrooms', $property?->bedrooms ?? 2) }}" class="form-control @error('bedrooms') is-invalid @enderror" min="1" max="15" required />
          @error('bedrooms')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propBathrooms" class="form-label">Bathrooms <span class="required-star">*</span></label>
          <input type="number" id="propBathrooms" name="bathrooms" value="{{ old('bathrooms', $property?->bathrooms ?? 2) }}" class="form-control @error('bathrooms') is-invalid @enderror" min="1" max="15" required />
          @error('bathrooms')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propAreaSqFt" class="form-label">Built-up Area (sq.ft)</label>
          <input type="number" id="propAreaSqFt" name="area_sqft" value="{{ old('area_sqft', $property?->area_sqft) }}" class="form-control @error('area_sqft') is-invalid @enderror" min="100" placeholder="e.g. 1200" />
          @error('area_sqft')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propFurnishing" class="form-label">Furnishing Details</label>
          <input type="text" id="propFurnishing" name="furnishing" value="{{ old('furnishing', $property?->furnishing) }}" class="form-control @error('furnishing') is-invalid @enderror" placeholder="e.g. Semi-Furnished (Wardrobes, Modular Kitchen)" />
          @error('furnishing')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propRent" class="form-label">Monthly Rent (₹) <span class="required-star">*</span></label>
          <input type="number" id="propRent" name="monthly_rent" value="{{ old('monthly_rent', $property?->monthly_rent) }}" class="form-control @error('monthly_rent') is-invalid @enderror" min="500" step="100" placeholder="e.g. 14000" required />
          @error('monthly_rent')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="propDeposit" class="form-label">Security Deposit (₹) <span class="required-star">*</span></label>
          <input type="number" id="propDeposit" name="security_deposit" value="{{ old('security_deposit', $property?->security_deposit) }}" class="form-control @error('security_deposit') is-invalid @enderror" min="0" step="500" placeholder="e.g. 28000" required />
          @error('security_deposit')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group full-width">
          <label class="amenity-chip" style="width:fit-content;">
            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $property?->is_featured)) />
            <span>Feature on User Portal Home Page</span>
          </label>
        </div>

        <div class="form-group full-width">
          <label for="propDescription" class="form-label">Description <span class="required-star">*</span></label>
          <textarea id="propDescription" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="Describe layout, ventilation, nearby landmarks, and parking details..." required>{{ old('description', $property?->description) }}</textarea>
          @error('description')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group full-width">
          <span class="form-label">Amenities</span>
          @php
            $selectedAmenities = old('amenities', $property?->amenities ?? ['Covered Parking', '24/7 Water Supply']);
          @endphp
          <div class="amenities-grid">
            @foreach($amenityOptions as $amenity)
              <label class="amenity-chip">
                <input type="checkbox" name="amenities[]" value="{{ $amenity }}" @checked(in_array($amenity, $selectedAmenities ?? [])) />
                <span>{{ $amenity }}</span>
              </label>
            @endforeach
          </div>
        </div>

        <div class="form-group full-width">
          <label for="propImageFile" class="form-label">Property Images Upload &amp; Preview</label>
          <input type="hidden" name="preset_image" id="presetImageInput" value="{{ old('preset_image', $presetImages[0]['path']) }}" />
          <div class="image-upload-box">
            <div class="image-preview-frame">
              <img id="propImagePreview" src="{{ $property ? $property->primary_image_url : asset($presetImages[0]['path']) }}" alt="Property preview" />
            </div>
            <div>
              <input type="file" id="propImageFile" name="images[]" class="form-control @error('images.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp,image/gif" multiple />
              <p class="form-hint" style="margin-top:8px;">Upload up to 6 JPG/PNG/WebP images (max 4MB each), or choose a built-in sample below:</p>
              @error('images.*')<div class="form-error">{{ $message }}</div>@enderror

              <div class="preset-thumbs" id="presetImagesWrap">
                @foreach($presetImages as $preset)
                  <button
                    type="button"
                    class="preset-thumb-btn"
                    data-path="{{ $preset['path'] }}"
                    data-src="{{ asset($preset['path']) }}"
                    title="Use {{ $preset['label'] }} sample"
                  >
                    <img src="{{ asset($preset['path']) }}" alt="{{ $preset['label'] }}" />
                  </button>
                @endforeach
              </div>
            </div>
          </div>

          @if($isEdit && $property->images->isNotEmpty())
            <div style="margin-top:14px;">
              <span class="form-label" style="display:block;margin-bottom:8px;">Existing Gallery Images (check to remove)</span>
              <div style="display:flex;flex-wrap:wrap;gap:12px;">
                @foreach($property->images as $img)
                  <label style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:8px;border:1px solid #e2e8f0;border-radius:10px;cursor:pointer;background:#fff;">
                    <img src="{{ $img->url }}" alt="Property photo" style="width:84px;height:60px;object-fit:cover;border-radius:6px;" />
                    <span style="font-size:0.75rem;color:#64748b;">
                      <input type="checkbox" name="delete_images[]" value="{{ $img->id }}" /> Remove
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </div>

      <div class="form-actions">
        <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" id="propertySubmitBtn">
          {{ $isEdit ? 'Update Property' : 'Save Property' }}
        </button>
      </div>
    </form>
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const previewImg = document.getElementById('propImagePreview');
    const fileInput = document.getElementById('propImageFile');
    const presetInput = document.getElementById('presetImageInput');
    const presetButtons = document.querySelectorAll('.preset-thumb-btn');

    presetButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (fileInput) fileInput.value = '';
        if (presetInput) presetInput.value = btn.dataset.path;
        if (previewImg) previewImg.src = btn.dataset.src;
        presetButtons.forEach(b => b.classList.toggle('selected', b === btn));
      });
    });

    if (fileInput) {
      fileInput.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
          if (ev.target && ev.target.result && previewImg) {
            previewImg.src = ev.target.result;
          }
        };
        reader.readAsDataURL(file);
      });
    }
  });
</script>
@endpush
