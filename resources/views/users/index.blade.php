@extends('layouts.app')

@section('title', 'Manage Users')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<style>
    /* Styling Signature Pad */
    .signature-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        border: 1px dashed #ced4da;
    }

    canvas#signature-pad, canvas#edit-signature-pad {
        border: 2px solid #000;
        background-color: #fff;
        border-radius: 4px;
        cursor: crosshair;
        max-width: 100%; /* Agar canvas tidak melebar di HP */
    }

    /* --- FIX: TOMBOL NGACOR & ALIGNMENT --- */
    /* 1. Paksa Search Input sejajar vertical */
    div.dataTables_wrapper div.dataTables_filter {
        text-align: right;
        margin: 0 !important;
        padding: 0 !important;
        display: flex;
        align-items: center;
    }
    
    /* 2. Paksa Tombol Export sejajar vertical */
    div.dataTables_wrapper .dt-buttons {
        margin: 0 !important;
        display: flex;
        align-items: center;
    }

    /* 3. Jarak antar elemen */
    .card-header.dt-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px; /* Jarak aman saat di mobile */
        padding: 1.5rem;
    }

    /* Mobile Responsive Tweaks */
    @media (max-width: 767.98px) {
        .card-header.dt-header {
            flex-direction: column;
            align-items: stretch;
        }
        div.dataTables_wrapper div.dataTables_filter {
            justify-content: space-between;
            margin-top: 10px !important;
        }
        .add-new {
            width: 100%;
        }
        .add-new .btn {
            width: 100%; /* Tombol Add full width di HP */
        }
    }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-datatable table-responsive text-nowrap">
            <table id="users_list" class="datatables-users table table-hover w-100">
                <thead>
                    <tr>
                        <th style="width: 10px;"></th>
                        <th style="width: 30px;">ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Role</th>
                        <th>Position</th>
                        <th>Signature</th>
                        <th style="width: 80px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td></td>
                        <td>{{ $user->id }}</td>
                        <td>
                            <span class="fw-medium">{{ $user->name }}</span>
                        </td>
                        <td>{{ $user->fullname }}</td>
                        <td>{{ $user->email }}</td>
                        <td title="{{ $user->address }}">{{ Str::limit($user->address, 20) }}</td>
                        <td>
                            @if($user->access_level == 2)
                                <span class="badge rounded-pill bg-label-success">Admin</span>
                            @elseif($user->access_level == 1)
                                <span class="badge rounded-pill bg-label-warning">Staff</span>
                            @else
                                <span class="badge rounded-pill bg-label-secondary">User</span>
                            @endif
                        </td>
                        <td>
                            @if($user->access_level == 2) Admin
                            @elseif($user->access_level == 1) Staff
                            @else User
                            @endif
                        </td>
                        <td>
                            @if($user->signature)
                                <img src="{{ $user->signature }}" alt="Signature" style="width: 60px; height: 30px; object-fit: contain; border: 1px solid #eee; background: #fff; padding: 2px; border-radius: 4px;" />
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <a href="/profile/{{ $user->name }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect" title="View Profile">
                                    <i class="ri-eye-line ri-20px"></i>
                                </a>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="ri-more-2-line"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item waves-effect edit-record" href="javascript:;" data-id="{{ $user->id }}">
                                            <i class="ri-edit-box-line me-2"></i><span>Edit</span>
                                        </a>
                                        <a class="dropdown-item waves-effect delete-record text-danger" href="javascript:;" data-id="{{ $user->id }}">
                                            <i class="ri-delete-bin-7-line me-2"></i><span>Delete</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addNewUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-simple modal-add-new-address">
        <div class="modal-content">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body p-0">
                <div class="text-center mb-6">
                    <h4 class="address-title mb-2">Add New User</h4>
                    <p class="address-subtitle">Add new user for new account</p>
                </div>
                <form id="addNewUserForm" class="row g-5">
                    @csrf
                    <div class="col-12">
                        <div class="row g-5">
                            <div class="col-md mb-md-0 mb-5">
                                <div class="form-check custom-option custom-option-icon checked">
                                    <label class="form-check-label custom-option-content" for="customRadioIcon1">
                                        <span class="custom-option-body">
                                            <i class="ri-user-line"></i>
                                            <span class="custom-option-title mb-2">User</span>
                                            <small> Create & edit own logbook. </small>
                                        </span>
                                        <input name="customRadioIcon-01" class="form-check-input" type="radio" value="0" id="customRadioIcon1" checked>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md mb-md-0 mb-5">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="customRadioIcon2">
                                        <span class="custom-option-body">
                                            <i class="ri-customer-service-2-line"></i>
                                            <span class="custom-option-title mb-2"> Staff </span>
                                            <small> Create, edit & approve. </small>
                                        </span>
                                        <input name="customRadioIcon-01" class="form-check-input" type="radio" value="1" id="customRadioIcon2">
                                    </label>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="customRadioIcon3">
                                        <span class="custom-option-body">
                                            <i class="ri-admin-line"></i>
                                            <span class="custom-option-title mb-2"> Admin </span>
                                            <small> Full Access. </small>
                                        </span>
                                        <input name="customRadioIcon-01" class="form-check-input" type="radio" value="2" id="customRadioIcon3">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressFirstName" name="modalAddressFirstName" class="form-control" placeholder="John" required />
                            <label for="modalAddressFirstName">First Name</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressLastName" name="modalAddressLastName" class="form-control" placeholder="Doe" required />
                            <label for="modalAddressLastName">Last Name</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalUsername" name="modalUsername" class="form-control" placeholder="LunarEcho" required />
                            <label for="modalUsername">Username</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalGelar" name="modalGelar" class="form-control" placeholder="S.Kom." />
                            <label for="modalGelar">Title</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <select id="modalAddressCountry" name="modalAddressCountry" class="select2 form-select">
                                <option value="Indonesia" selected>Indonesia</option>
                                <option value="United States">United States</option>
                            </select>
                            <label for="modalAddressCountry">Country</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="email" id="modalAddressEmail" name="modalAddressEmail" class="form-control" placeholder="user@example.com" required />
                            <label for="modalAddressEmail">Email</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalPhoneNumber" name="modalPhoneNumber" class="form-control" placeholder="+62" required />
                            <label for="modalPhoneNumber">Phone Number</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressAddress1" name="modalAddressAddress1" class="form-control" placeholder="Street Address" required />
                            <label for="modalAddressAddress1">Address Line 1</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressAddress2" name="modalAddressAddress2" class="form-control" placeholder="Apartment" />
                            <label for="modalAddressAddress2">Address Line 2</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressCity" name="modalAddressCity" class="form-control" placeholder="Jakarta" required />
                            <label for="modalAddressCity">City</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressState" name="modalAddressState" class="form-control" placeholder="DKI Jakarta" required />
                            <label for="modalAddressState">State</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="modalAddressZipCode" name="modalAddressZipCode" class="form-control" placeholder="10110" required />
                            <label for="modalAddressZipCode">Zip Code</label>
                        </div>
                    </div>
                    <div class="col-12 mt-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="technician" name="technician" />
                            <label for="technician">Is this user a technician?</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Signature</label>
                        <div class="signature-container">
                            <canvas id="signature-pad" width="400" height="200"></canvas>
                            <div class="mt-2">
                                <button id="clear-button" class="btn btn-sm btn-outline-danger waves-effect">
                                    <i class="ri-eraser-line me-1"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="signature" name="signature">
                    
                    <div class="col-12 mt-6 d-flex flex-wrap justify-content-center gap-4">
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-simple modal-add-new-address">
        <div class="modal-content">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body p-0">
                <div class="text-center mb-6">
                    <h4 class="address-title mb-2">Edit User</h4>
                    <p class="address-subtitle">Edit user details</p>
                </div>
                <form id="editUserForm" class="row g-5">
                    @method('PUT')
                    @csrf
                    <div class="col-12">
                        <div class="row g-5">
                            <div class="col-md mb-md-0 mb-5">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="editRadioIcon1">
                                        <span class="custom-option-body">
                                            <i class="ri-user-line"></i>
                                            <span class="custom-option-title mb-2">User</span>
                                            <small> Create & edit own logbook. </small>
                                        </span>
                                        <input name="editRadioIcon-01" class="form-check-input" type="radio" value="0" id="editRadioIcon1">
                                    </label>
                                </div>
                            </div>
                            <div class="col-md mb-md-0 mb-5">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="editRadioIcon2">
                                        <span class="custom-option-body">
                                            <i class="ri-customer-service-2-line"></i>
                                            <span class="custom-option-title mb-2"> Staff </span>
                                            <small> Create, edit, approve. </small>
                                        </span>
                                        <input name="editRadioIcon-01" class="form-check-input" type="radio" value="1" id="editRadioIcon2">
                                    </label>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="editRadioIcon3">
                                        <span class="custom-option-body">
                                            <i class="ri-admin-line"></i>
                                            <span class="custom-option-title mb-2"> Admin </span>
                                            <small> Full Access. </small>
                                        </span>
                                        <input name="editRadioIcon-01" class="form-check-input" type="radio" value="2" id="editRadioIcon3">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="editUserId" name="user_id">
                    
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editFirstName" name="editFirstName" class="form-control" required />
                            <label for="editFirstName">First Name</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editLastName" name="editLastName" class="form-control" required />
                            <label for="editLastName">Last Name</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editUsername" name="editUsername" class="form-control" required />
                            <label for="editUsername">Username</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editGelar" name="editGelar" class="form-control" />
                            <label for="editGelar">Title</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <select id="editCountry" name="editCountry" class="select2 form-select">
                                <option value="Indonesia">Indonesia</option>
                                <option value="United States">United States</option>
                            </select>
                            <label for="editCountry">Country</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="email" id="editEmail" name="editEmail" class="form-control" required />
                            <label for="editEmail">Email</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editPhoneNumber" name="editPhoneNumber" class="form-control" required />
                            <label for="editPhoneNumber">Phone Number</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editAddress1" name="editAddress1" class="form-control" required />
                            <label for="editAddress1">Address Line 1</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editAddress2" name="editAddress2" class="form-control" />
                            <label for="editAddress2">Address Line 2</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editCity" name="editCity" class="form-control" required />
                            <label for="editCity">City</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editState" name="editState" class="form-control" required />
                            <label for="editState">State</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-floating form-floating-outline">
                            <input type="text" id="editZipCode" name="editZipCode" class="form-control" required />
                            <label for="editZipCode">Zip Code</label>
                        </div>
                    </div>
                    <div class="col-12 mt-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="editTechnician" name="editTechnician" />
                            <label for="editTechnician">Is this user a technician?</label>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label fw-medium">Signature</label>
                        <div class="signature-container">
                            <canvas id="edit-signature-pad" width="400" height="200"></canvas>
                            <div class="mt-2">
                                <button id="edit-clear-button" class="btn btn-sm btn-outline-danger waves-effect">
                                    <i class="ri-eraser-line me-1"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="editSignature" name="editSignature">
                    
                    <div class="col-12 mt-6 d-flex flex-wrap justify-content-center gap-4">
                        <button type="submit" class="btn btn-primary">Update User</button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // ---------------------------------------------------
    // 1. SIGNATURE PAD UTILITIES
    // ---------------------------------------------------
    function initSignaturePad(canvasId, clearBtnId) {
        const canvas = document.getElementById(canvasId);
        const clearBtn = document.getElementById(clearBtnId);
        
        if (!canvas) return;

        const ctx = canvas.getContext("2d");
        let drawing = false;
        let prevX = 0;
        let prevY = 0;

        ctx.strokeStyle = "#000";
        ctx.lineWidth = 2;
        ctx.lineJoin = "round";

        function draw(x, y) {
            ctx.beginPath();
            ctx.moveTo(prevX, prevY);
            ctx.lineTo(x, y);
            ctx.closePath();
            ctx.stroke();
            prevX = x;
            prevY = y;
        }

        function getPos(e) {
            const rect = canvas.getBoundingClientRect();
            return {
                x: e.clientX - rect.left,
                y: e.clientY - rect.top
            };
        }

        $(canvas).on('mousedown', function(e) {
            drawing = true;
            const pos = getPos(e);
            prevX = pos.x;
            prevY = pos.y;
        });

        $(canvas).on('mousemove', function(e) {
            if (!drawing) return;
            const pos = getPos(e);
            draw(pos.x, pos.y);
        });

        $(canvas).on('mouseup mouseleave', function() {
            drawing = false;
        });

        if (clearBtn) {
            $(clearBtn).on('click', function(e) {
                e.preventDefault();
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            });
        }
    }

    initSignaturePad('signature-pad', 'clear-button');
    initSignaturePad('edit-signature-pad', 'edit-clear-button');

    function isCanvasBlank(canvas) {
        const blank = document.createElement('canvas');
        blank.width = canvas.width;
        blank.height = canvas.height;
        return canvas.toDataURL() === blank.toDataURL();
    }

    // ---------------------------------------------------
    // 2. DATATABLES CONFIGURATION (DOM FIX & RESPONSIVE)
    // ---------------------------------------------------
    var dt_user_table = $('#users_list').DataTable({
        responsive: {
            details: {
                display: $.fn.dataTable.Responsive.display.modal({
                    header: function (row) {
                        var data = row.data();
                        return 'Detail Pengguna: ' + data[3]; // data[3] is Full Name
                    }
                }),
                type: 'column',
                renderer: $.fn.dataTable.Responsive.renderer.tableAll({
                    tableClass: 'table'
                })
            }
        },
        language: {
            sLengthMenu: 'Show _MENU_',
            search: '',
            searchPlaceholder: 'Search Users'
        },
        columnDefs: [
            {
                // CONTROL COLUMN (Tombol Plus/Minus di HP)
                className: 'control',
                orderable: false,
                targets: 0,
                responsivePriority: 1 // Selalu muncul
            },
            {
                // USERNAME
                targets: 2,
                responsivePriority: 1 // Selalu muncul
            },
            {
                // ACTIONS
                targets: -1,
                responsivePriority: 2 // Prioritas kedua
            },
            {
                // Hide other columns on small screens
                targets: [4, 5, 8, 9], // Email, Address, Signature
                responsivePriority: 10 // Sembunyikan duluan
            }
        ],
        // --- DOM Layout Fix (Flexbox Bootstrap) ---
        // B = Buttons (Export), f = Filter (Search), t = Table, i = Info, p = Pagination
        dom:
            '<"card-header dt-header border-bottom"' + 
                '<"d-flex align-items-center" B>' + // Kiri: Export Button
                '<"d-flex align-items-center gap-2" f <"add-new"> >' + // Kanan: Search + Add New
            '>t' + // Tabel
            '<"row mx-2 mt-3"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>', // Footer
        
        buttons: [
            {
                extend: 'collection',
                className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
                text: '<i class="ri-upload-2-line ri-16px me-2"></i> Export',
                buttons: [
                    { extend: 'print', className: 'dropdown-item', exportOptions: { columns: ':visible' } },
                    { extend: 'csv', className: 'dropdown-item', exportOptions: { columns: ':visible' } },
                    { extend: 'excel', className: 'dropdown-item', exportOptions: { columns: ':visible' } },
                    { extend: 'pdf', className: 'dropdown-item', exportOptions: { columns: ':visible' } },
                    { extend: 'copy', className: 'dropdown-item', exportOptions: { columns: ':visible' } }
                ]
            }
        ]
    });

    // Inject "Add New User" button manual ke dalam div <"add-new">
    $('.add-new').html(
        "<button class='btn btn-primary waves-effect waves-light text-nowrap' data-bs-toggle='modal' data-bs-target='#addNewUser'><i class='ri-add-line me-1'></i> Add New</button>"
    );

    // ---------------------------------------------------
    // 3. HELPER FUNCTIONS & VALIDATION
    // ---------------------------------------------------
    
    // PERMINTAAN: Hapus getItem di awal, hanya tampilkan jika ada di AJAX success
    // (Kode sessionStorage.getItem dihapus dari sini)

    // Username formatter
    $('#modalUsername, #editUsername').on('input', function() {
        var val = $(this).val().toLowerCase().replace(/[^a-z0-9]/g, '');
        $(this).val(val);
    });

    // ---------------------------------------------------
    // 4. ADD USER SUBMISSION
    // ---------------------------------------------------
    var isSubmitting = false;
    $('#addNewUserForm').on('submit', function (e) {
        e.preventDefault();
        if (isSubmitting) return;

        var canvas = document.getElementById('signature-pad');
        
        if (canvas && isCanvasBlank(canvas)) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian!',
                text: 'Harap berikan tanda tangan.',
                customClass: { confirmButton: 'btn btn-warning' }
            });
            return false;
        }

        isSubmitting = true;
        
        if (canvas) {
            document.getElementById('signature').value = canvas.toDataURL('image/png');
        }

        $.ajax({
            url: '{{ route("users.store") }}',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    // PERMINTAAN: Set Item saja, nanti di-get setelah reload (oleh layout global jika ada)
                    sessionStorage.setItem('successMessage', data.message);
                    
                    // Kita tampilkan alert sesaat sebelum reload agar user tau
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: data.message,
                        customClass: { confirmButton: 'btn btn-danger' }
                    });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error!', text: 'Terjadi kesalahan jaringan.' });
            },
            complete: function() {
                isSubmitting = false;
            }
        });
    });

    // ---------------------------------------------------
    // 5. EDIT USER (FETCH & SUBMIT)
    // ---------------------------------------------------
    $('#users_list').on('click', '.edit-record', function () {
        var userId = $(this).data('id');
        
        var editCanvas = document.getElementById('edit-signature-pad');
        if (editCanvas) {
            var ctx = editCanvas.getContext('2d');
            ctx.clearRect(0, 0, editCanvas.width, editCanvas.height);
        }

        $.ajax({
            url: '{{ route("users.edit", ":id") }}'.replace(':id', userId),
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    var user = data.user;
                    
                    $('#editUserId').val(user.id);
                    $('#editFirstName').val(user.first_name);
                    $('#editLastName').val(user.last_name);
                    $('#editGelar').val(user.gelar);
                    $('#editUsername').val(user.username);
                    $('#editEmail').val(user.email);
                    $('#editCountry').val(user.country).trigger('change');
                    $('#editAddress1').val(user.address1);
                    $('#editAddress2').val(user.address2);
                    $('#editPhoneNumber').val(user.phone_number);
                    $('#editCity').val(user.city);
                    $('#editState').val(user.state);
                    $('#editZipCode').val(user.zip_code);
                    $('#editTechnician').prop('checked', user.technician == 1);

                    $('.form-check.custom-option').removeClass('checked');
                    var radioId = '#editRadioIcon1';
                    if (user.access_level == 2) radioId = '#editRadioIcon3';
                    else if (user.access_level == 1) radioId = '#editRadioIcon2';
                    $(radioId).prop('checked', true).closest('.form-check.custom-option').addClass('checked');

                    if (user.signature && editCanvas) {
                        var img = new Image();
                        img.src = user.signature;
                        img.onload = function() {
                            editCanvas.getContext('2d').drawImage(img, 0, 0, editCanvas.width, editCanvas.height);
                        };
                    }

                    $('#editUserModal').modal('show');
                } else {
                    Swal.fire({ icon: 'error', text: data.message });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', text: 'Gagal mengambil data user.' });
            }
        });
    });

    $('#editUserForm').on('submit', function (e) {
        e.preventDefault();
        var canvas = document.getElementById('edit-signature-pad');
        
        if (canvas && isCanvasBlank(canvas)) {
            Swal.fire({ icon: 'warning', text: 'Harap berikan tanda tangan.' });
            return false;
        }

        if (canvas) {
            document.getElementById('editSignature').value = canvas.toDataURL('image/png');
        }

        var userId = $('#editUserId').val();

        $.ajax({
            url: '{{ route("users.update", ":id") }}'.replace(':id', userId),
            type: 'PUT',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    sessionStorage.setItem('successMessage', data.message);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        $('#editUserModal').modal('hide');
                        location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', text: data.message });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', text: 'Gagal update user.' });
            }
        });
    });

    // ---------------------------------------------------
    // 6. DELETE USER
    // ---------------------------------------------------
    $('#users_list').on('click', '.delete-record', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus User?',
            text: "Data tidak bisa dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus!',
            customClass: {
                confirmButton: 'btn btn-danger me-3',
                cancelButton: 'btn btn-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("users.destroy", ":id") }}'.replace(':id', id),
                    type: 'DELETE',
                    data: { _token: $('meta[name="csrf-token"]').attr('content') },
                    success: function(data) {
                        if (data.success) {
                            sessionStorage.setItem('successMessage', data.message);
                            location.reload();
                        } else {
                            Swal.fire({ icon: 'error', text: data.message });
                        }
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', text: 'Gagal menghapus user.' });
                    }
                });
            }
        });
    });
});
</script>
@endsection