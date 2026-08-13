@extends('admin.layout')
@section('page-title', 'Menu Categories')
@section('content')

@if (session('success'))
  <div class="admin-alert admin-alert-success">
    <i class="fas fa-check-circle"></i>
    <span>{{ session('success') }}</span>
  </div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check the category details.</strong>
      <ul style="margin:6px 0 0 18px;padding:0">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif

<div class="panel-header">
  <div>
      <h3><i class="fas fa-tags"></i> Category Management</h3>
    <p style="color:#999;font-size:.82rem">Organize your menu categories</p>
  </div>
  <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addCategoryModal')">
    <i class="fas fa-plus"></i> Add Category
  </button>
</div>

<div class="cat-grid">
  @forelse($categories as $category)
    @php $categoryImage = $category->image_url; @endphp
    <div class="cat-card">
      <div class="cc-image">
        <img
          src="{{ $categoryImage }}"
          alt="{{ $category->name }}"
          onerror="this.src='{{ \App\Models\Category::DEFAULT_IMAGE_URL }}'"
        >
      </div>
      <div class="cc-info">
        <h4>{{ $category->name }}</h4>
        <p>{{ $category->products_count }} products · Order: {{ $category->sort_order }}</p>
      </div>
      <div class="cc-actions">
        <button
          type="button"
          class="btn btn-outline btn-sm edit-category-btn"
          data-update-url="{{ route('admin.categories.update', $category) }}"
          data-name="{{ $category->name }}"
          data-key="{{ $category->key }}"
          data-image-url="{{ $categoryImage }}"
          data-sort-order="{{ $category->sort_order }}"
          aria-label="Edit {{ $category->name }}"
        >
          <i class="fas fa-edit"></i>
        </button>
        <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" onsubmit="return confirm('Delete this category?')">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none"><i class="fas fa-trash"></i></button>
        </form>
      </div>
    </div>
  @empty
    <p style="color:#bbb;text-align:center;padding:40px">No categories yet.</p>
  @endforelse
</div>

{{-- Add Category Modal --}}
<div id="addCategoryModal" class="modal-overlay {{ $errors->any() ? 'active' : '' }}" style="{{ $errors->any() ? 'display:flex' : 'display:none' }}">
  <div class="modal-box">
    <div class="modal-head">
      <h2>Add Category</h2>
      <button type="button" class="modal-close" onclick="closeModal('addCategoryModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-group"><label class="form-label">Category Name</label><input type="text" name="name" class="form-input" value="{{ old('name') }}" required></div>
      <div class="form-group">
        <label class="form-label">Upload Category Image</label>
        <input type="file" name="icon_file" class="form-input" accept="image/png,image/jpeg,image/webp,image/gif">
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Accepted: JPG, PNG, WEBP, or GIF up to 4MB.</small>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Image URL</label><input type="text" name="icon" class="form-input" value="{{ old('icon') }}" placeholder="https://example.com/category.png"><small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Optional fallback. Uploaded image is used first.</small></div>
        <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-input" value="{{ old('sort_order') }}" placeholder="1"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Key (unique slug)</label>
        <input type="text" name="key" class="form-input" value="{{ old('key') }}" placeholder="burgers" required>
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Use a unique lowercase slug like burgers, drinks, or rice-meals.</small>
      </div>
      <div class="modal-actions mt-3">
        <button type="button" class="btn btn-outline" onclick="closeModal('addCategoryModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Category</button>
      </div>
    </form>
  </div>
</div>

{{-- Edit Category Modal --}}
<div id="editCategoryModal" class="modal-overlay" style="display:none">
  <div class="modal-box">
    <div class="modal-head">
      <h2>Edit Category</h2>
      <button type="button" class="modal-close" onclick="closeModal('editCategoryModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="" id="editCategoryForm" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      <div class="form-group"><label class="form-label">Category Name</label><input type="text" name="name" id="editCategoryName" class="form-input" required></div>
      <div class="form-group">
        <label class="form-label">Upload New Category Image</label>
        <input type="file" name="icon_file" class="form-input" accept="image/png,image/jpeg,image/webp,image/gif">
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Leave blank to keep the current image.</small>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Image URL</label><input type="text" name="icon" id="editCategoryImage" class="form-input" placeholder="https://example.com/category.png"><small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Optional fallback. Uploaded image is used first.</small></div>
        <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" id="editCategorySortOrder" class="form-input" placeholder="1"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Key (unique slug)</label>
        <input type="text" name="key" id="editCategoryKey" class="form-input" placeholder="burgers" required>
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Use a unique lowercase slug like burgers, drinks, or rice-meals.</small>
      </div>
      <div class="modal-actions mt-3">
        <button type="button" class="btn btn-outline" onclick="closeModal('editCategoryModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Category</button>
      </div>
    </form>
  </div>
</div>

@endsection

@push('scripts')
@if ($errors->any())
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('addCategoryModal');
  if (modal) {
    modal.style.display = 'flex';
    modal.classList.add('active');
  }
});
</script>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
  const editForm = document.getElementById('editCategoryForm');
  const nameInput = document.getElementById('editCategoryName');
  const keyInput = document.getElementById('editCategoryKey');
  const imageInput = document.getElementById('editCategoryImage');
  const sortOrderInput = document.getElementById('editCategorySortOrder');

  document.querySelectorAll('.edit-category-btn').forEach(button => {
    button.addEventListener('click', () => {
      editForm.action = button.dataset.updateUrl;
      nameInput.value = button.dataset.name || '';
      keyInput.value = button.dataset.key || '';
      imageInput.value = button.dataset.imageUrl || '';
      sortOrderInput.value = button.dataset.sortOrder || '';
      openModal('editCategoryModal');
    });
  });
});
</script>
@endpush
