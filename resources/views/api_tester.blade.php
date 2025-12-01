@extends('layouts.app')

@section('title', 'API Tester & Documentation')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0 text-white"><i class="ri-key-2-line me-2"></i>Auth Config</h5>
                </div>
                <div class="card-body mt-3">
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="text" id="apiToken" class="form-control" placeholder="Paste Bearer Token">
                        <label for="apiToken">Bearer Token (Sanctum)</label>
                    </div>
                    <button class="btn btn-primary w-100" id="saveTokenBtn" onclick="saveToken()">Save Token</button>
                </div>
            </div>

            <div class="card" style="height: 600px;">
                <div class="card-header border-bottom bg-light">
                    <h5 class="mb-0">Available Endpoints</h5>
                    <input type="text" id="searchEndpoint" class="form-control form-control-sm mt-2" placeholder="Search endpoint...">
                </div>
                <div class="list-group list-group-flush" id="endpointList" style="overflow-y: auto; height: 100%;">
                    </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                    <div>
                        <span class="badge bg-warning me-2" id="selectedMethod">METHOD</span>
                        <span class="fw-bold" id="selectedEndpointTitle">Select an Endpoint</span>
                    </div>
                    <small class="text-white-50" id="selectedUrl">/api/v1/...</small>
                </div>
                <div class="card-body mt-3" style="overflow-y: auto;">
                    <form id="apiTestForm">
                        <div id="dynamicInputs">
                            <div class="text-center mt-5 text-muted">
                                <i class="ri-arrow-left-line ri-3x"></i>
                                <p class="mt-2">Select an endpoint from the left menu to start testing.</p>
                            </div>
                        </div>
                        
                        <div id="actionButtons" class="d-none mt-4">
                            <hr class="my-3">
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-outline-secondary" onclick="clearConsole()">Clear Console</button>
                                <button type="submit" class="btn btn-success">
                                    <i class="ri-send-plane-fill me-2"></i>Send Request
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Response: <span id="responseStatus" class="badge bg-secondary">-</span></h6>
                            <button class="btn btn-xs btn-icon btn-text-secondary" onclick="copyResponse()" title="Copy JSON">
                                <i class="ri-file-copy-line"></i>
                            </button>
                        </div>
                        <div class="bg-label-secondary p-3 rounded position-relative">
                            <pre id="jsonResponse" style="max-height: 500px; overflow: auto; font-size: 12px; color: #2e2e2e; font-family: 'Consolas', monospace;">Waiting for request...</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // --- DATABASE ENDPOINTS LENGKAP (Sesuai api.php) ---
    const endpoints = [
        // ================= AUTHENTICATION =================
        { 
            group: '1. Auth', method: 'POST', url: '/api/v1/login', name: 'Login', 
            params: [
                { name: 'login', placeholder: 'Email/Username', value: '{{ Auth::user()->email ?? "" }}', required: true },
                { name: 'password', type: 'password', value: 'password', required: true },
                { name: 'device_name', value: 'Web Tester' }
            ]
        },
        { 
            group: '1. Auth', method: 'POST', url: '/api/v1/register', name: 'Register New User', 
            params: [
                { name: 'name', placeholder: 'Full Name' },
                { name: 'username', placeholder: 'Unique Username' },
                { name: 'email', placeholder: 'Email Address' },
                { name: 'password', type: 'password' },
                { name: 'password_confirmation', type: 'password' },
                { name: 'access_level', placeholder: '0=User, 1=Staff, 2=Admin', value: '0' },
                { name: 'position', placeholder: 'Position ID (e.g. 1)' }
            ]
        },
        { group: '1. Auth', method: 'POST', url: '/api/v1/logout', name: 'Logout', auth: true },
        { group: '1. Auth', method: 'GET', url: '/api/v1/profile', name: 'Get Profile', auth: true },
        { 
            group: '1. Auth', method: 'PUT', url: '/api/v1/profile', name: 'Update Profile', auth: true,
            params: [
                { name: 'name', placeholder: 'New Name' },
                { name: 'phone_number', placeholder: '0812...' },
                { name: 'address', placeholder: 'Jl...' }
            ]
        },
        { 
            group: '1. Auth', method: 'POST', url: '/api/v1/change-password', name: 'Change Password', auth: true,
            params: [
                { name: 'current_password', type: 'password' },
                { name: 'password', type: 'password', placeholder: 'New Password' },
                { name: 'password_confirmation', type: 'password' }
            ]
        },

        // ================= MASTER DATA (TOOLS) =================
        { group: '2. Tools', method: 'GET', url: '/api/v1/tools', name: 'Get All Tools', auth: true },
        { 
            group: '2. Tools', method: 'POST', url: '/api/v1/tools/save', name: 'Create/Update Tool', auth: true,
            params: [
                { name: 'tools_name', placeholder: 'Nama Alat' },
                { name: 'peralatan_id', placeholder: '0 = Baru, >0 = Update', value: '0' }
            ]
        },
        { 
            group: '2. Tools', method: 'POST', url: '/api/v1/tools/delete', name: 'Delete Tool', auth: true,
            params: [{ name: 'peralatan_id', placeholder: 'ID Alat to Delete' }]
        },

        // ================= MASTER DATA (POSITIONS) =================
        { group: '3. Positions', method: 'GET', url: '/api/v1/positions', name: 'Get Positions (Dropdown)', auth: true },
        { group: '3. Positions', method: 'GET', url: '/api/v1/positions-list', name: 'Get Positions (List)', auth: true },
        { 
            group: '3. Positions', method: 'POST', url: '/api/v1/positions/save', name: 'Create/Update Position', auth: true,
            params: [
                { name: 'position_name', placeholder: 'Nama Jabatan' },
                { name: 'position_id', placeholder: '0 = Baru, >0 = Update', value: '0' }
            ]
        },
        { 
            group: '3. Positions', method: 'POST', url: '/api/v1/positions/delete', name: 'Delete Position', auth: true,
            params: [{ name: 'position_id', placeholder: 'ID Position to Delete' }]
        },

        // ================= MASTER DATA (UNITS) =================
        { group: '4. Units', method: 'GET', url: '/api/v1/units', name: 'Get All Units', auth: true },
        { 
            group: '4. Units', method: 'POST', url: '/api/v1/units', name: 'Create Unit', auth: true,
            params: [{ name: 'nama', placeholder: 'Nama Unit Baru' }]
        },
        { 
            group: '4. Units', method: 'PUT', url: '/api/v1/units/{id}', name: 'Update Unit', auth: true,
            params: [
                { name: 'id', placeholder: 'Unit ID (URL)', isUrl: true, required: true },
                { name: 'nama', placeholder: 'Nama Unit Edit' }
            ]
        },
        { 
            group: '4. Units', method: 'DELETE', url: '/api/v1/units/{id}', name: 'Delete Unit', auth: true,
            params: [{ name: 'id', placeholder: 'Unit ID (URL)', isUrl: true, required: true }]
        },

        // ================= USERS =================
        { group: '5. Users', method: 'GET', url: '/api/v1/users', name: 'Get User List', auth: true },
        { group: '5. Users', method: 'GET', url: '/api/v1/technicians', name: 'Get Technicians', auth: true },
        { 
            group: '5. Users', method: 'GET', url: '/api/v1/users/{id}', name: 'Get User Detail', auth: true,
            params: [{ name: 'id', placeholder: 'User ID (URL)', isUrl: true }]
        },
        { 
            group: '5. Users', method: 'POST', url: '/api/v1/users', name: 'Create User (Admin)', auth: true,
            params: [
                { name: 'modalUsername', placeholder: 'Username' },
                { name: 'modalAddressEmail', placeholder: 'Email' },
                { name: 'modalAddressFirstName', placeholder: 'First Name' },
                { name: 'modalAddressLastName', placeholder: 'Last Name' },
                { name: 'customRadioIcon-01', placeholder: 'Level (0,1,2)', value: '0' },
                { name: 'modalAddressCountry', value: 'Indonesia' },
                { name: 'modalAddressAddress1', value: 'Jl. Test' },
                { name: 'modalPhoneNumber', value: '08123' },
                { name: 'modalAddressCity', value: 'Jakarta' },
                { name: 'modalAddressState', value: 'DKI' },
                { name: 'modalAddressZipCode', value: '12345' },
                { name: 'signature', placeholder: 'Base64 String', value: 'data:image/png;base64,...' }
            ]
        },
        { 
            group: '5. Users', method: 'DELETE', url: '/api/v1/users/{id}', name: 'Delete User', auth: true,
            params: [{ name: 'id', placeholder: 'User ID (URL)', isUrl: true }]
        },

        // ================= LOGBOOKS (HEADER) =================
        { 
            group: '6. Logbooks', method: 'GET', url: '/api/v1/logbooks', name: 'Get Logbooks', auth: true,
            params: [
                { name: 'unit_id', placeholder: 'Filter Unit ID (Optional)' },
                { name: 'date', placeholder: 'YYYY-MM-DD (Optional)' }
            ]
        },
        { group: '6. Logbooks', method: 'GET', url: '/api/v1/logbooks-statistics', name: 'Get Statistics', auth: true },
        { 
            group: '6. Logbooks', method: 'POST', url: '/api/v1/units/{unit_id}/logbooks', name: 'Create Logbook', auth: true,
            params: [
                { name: 'unit_id', placeholder: 'Unit ID (URL)', isUrl: true, required: true },
                { name: 'nameWithTitle', placeholder: 'Judul Logbook' },
                { name: 'dateWithTitle', type: 'date' },
                { name: 'radio_shift', placeholder: '1, 2, or 3' }
            ]
        },
        { 
            group: '6. Logbooks', method: 'POST', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}/approve', name: 'Approve Logbook', auth: true,
            params: [
                { name: 'unit_id', placeholder: 'Unit ID (URL)', isUrl: true },
                { name: 'logbook_id', placeholder: 'Logbook ID (URL)', isUrl: true }
            ]
        },
        { 
            group: '6. Logbooks', method: 'DELETE', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}', name: 'Delete Logbook', auth: true,
            params: [
                { name: 'unit_id', placeholder: 'Unit ID (URL)', isUrl: true },
                { name: 'logbook_id', placeholder: 'Logbook ID (URL)', isUrl: true }
            ]
        },

        // ================= LOGBOOK ITEMS =================
        { 
            group: '7. Logbook Items', method: 'GET', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}/items', name: 'Get Items List', auth: true,
            params: [
                { name: 'unit_id', isUrl: true }, { name: 'logbook_id', isUrl: true }
            ]
        },
        { 
            group: '7. Logbook Items', method: 'POST', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}/items', name: 'Create Item', auth: true,
            params: [
                { name: 'unit_id', isUrl: true }, { name: 'logbook_id', isUrl: true },
                { name: 'catatan', placeholder: 'Detail pekerjaan...' },
                { name: 'tools', placeholder: 'Alat yg dipakai' },
                { name: 'teknisi', placeholder: 'User ID Teknisi' },
                { name: 'tanggal_kegiatan', type: 'date' },
                { name: 'mulai', type: 'time' },
                { name: 'selesai', type: 'time' }
            ]
        },
        { 
            group: '7. Logbook Items', method: 'PUT', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}/items/{item_id}', name: 'Update Item', auth: true,
            params: [
                { name: 'unit_id', isUrl: true }, { name: 'logbook_id', isUrl: true }, { name: 'item_id', isUrl: true },
                { name: 'catatan', placeholder: 'Update pekerjaan...' },
                { name: 'tools', placeholder: 'Update Alat' },
                { name: 'teknisi', placeholder: 'Update ID Teknisi' },
                { name: 'tanggal_kegiatan', type: 'date' },
                { name: 'mulai', type: 'time' },
                { name: 'selesai', type: 'time' }
            ]
        },
        { 
            group: '7. Logbook Items', method: 'DELETE', url: '/api/v1/units/{unit_id}/logbooks/{logbook_id}/items/{item_id}', name: 'Delete Item', auth: true,
            params: [
                { name: 'unit_id', isUrl: true }, { name: 'logbook_id', isUrl: true }, { name: 'item_id', isUrl: true }
            ]
        },
        { 
            group: '7. Logbook Items', method: 'GET', url: '/api/v1/logbook-items/by-teknisi', name: 'Get My Tasks (Teknisi)', auth: true 
        },
        { 
            group: '7. Logbook Items', method: 'GET', url: '/api/v1/teknisi-summary', name: 'Get Summary (Teknisi)', auth: true 
        },

        // ================= NOTIFICATIONS =================
        { group: '8. Notifications', method: 'GET', url: '/api/v1/notifications', name: 'Get All Notifications', auth: true },
        { group: '8. Notifications', method: 'GET', url: '/api/v1/notifications/unread-count', name: 'Get Unread Count', auth: true },
        { 
            group: '8. Notifications', method: 'POST', url: '/api/v1/notifications', name: 'Create Notification', auth: true,
            params: [
                { name: 'title', placeholder: 'Judul Notif' },
                { name: 'body', placeholder: 'Isi Pesan' },
                { name: 'user_ids[]', placeholder: 'ID User Penerima (misal: 1)' }, 
                { name: 'link', placeholder: 'Optional Link' }
            ]
        },
        { 
            group: '8. Notifications', method: 'PATCH', url: '/api/v1/notifications/{id}/read', name: 'Mark As Read', auth: true,
            params: [{ name: 'id', placeholder: 'Notif ID (URL)', isUrl: true }]
        },
        { group: '8. Notifications', method: 'PATCH', url: '/api/v1/notifications/read-all', name: 'Mark All Read', auth: true },
        { 
            group: '8. Notifications', method: 'DELETE', url: '/api/v1/notifications/{id}', name: 'Delete Notification', auth: true,
            params: [{ name: 'id', placeholder: 'Notif ID (URL)', isUrl: true }]
        }
    ];

    let currentEndpoint = null;

    $(document).ready(function() {
        // Load Token
        const savedToken = localStorage.getItem('api_bearer_token');
        if(savedToken) {
            $('#apiToken').val(savedToken);
        }

        renderEndpointList();

        // Search Filter
        $('#searchEndpoint').on('keyup', function() {
            renderEndpointList($(this).val().toLowerCase());
        });

        // Handle Submit
        $('#apiTestForm').on('submit', function(e) {
            e.preventDefault();
            sendRequest();
        });
    });

    function saveToken(tokenToSave = null) {
        const token = tokenToSave || $('#apiToken').val();
        if(token) {
            localStorage.setItem('api_bearer_token', token);
            $('#apiToken').val(token);
            
            const btn = $('#saveTokenBtn');
            const originalText = btn.text();
            btn.text('Saved!').removeClass('btn-primary').addClass('btn-success');
            setTimeout(() => btn.text(originalText).addClass('btn-primary').removeClass('btn-success'), 1500);
        }
    }

    function renderEndpointList(search = '') {
        const list = $('#endpointList');
        list.empty();
        
        let currentGroup = '';

        endpoints.forEach((ep, index) => {
            if(search && !ep.name.toLowerCase().includes(search) && !ep.group.toLowerCase().includes(search)) return;

            // Group Header
            if(ep.group !== currentGroup) {
                list.append(`<div class="list-group-item bg-light fw-bold text-uppercase small mt-2">${ep.group}</div>`);
                currentGroup = ep.group;
            }

            let badgeClass = 'bg-secondary';
            if(ep.method === 'GET') badgeClass = 'bg-info';
            if(ep.method === 'POST') badgeClass = 'bg-success';
            if(ep.method === 'PUT' || ep.method === 'PATCH') badgeClass = 'bg-warning text-dark';
            if(ep.method === 'DELETE') badgeClass = 'bg-danger';

            const item = `
                <a href="javascript:;" class="list-group-item list-group-item-action py-2" onclick="selectEndpoint(${index})">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <small class="mb-0 fw-medium">${ep.name}</small>
                        <span class="badge ${badgeClass}" style="font-size: 9px;">${ep.method}</span>
                    </div>
                </a>
            `;
            list.append(item);
        });
    }

    function selectEndpoint(index) {
        currentEndpoint = endpoints[index];
        $('#selectedEndpointTitle').text(currentEndpoint.name);
        $('#selectedMethod').text(currentEndpoint.method);
        $('#selectedUrl').text(currentEndpoint.url);
        
        // Warna Badge Method
        const methodBadge = $('#selectedMethod');
        methodBadge.removeClass('bg-info bg-success bg-warning bg-danger bg-secondary text-dark');
        if(currentEndpoint.method === 'GET') methodBadge.addClass('bg-info');
        else if(currentEndpoint.method === 'POST') methodBadge.addClass('bg-success');
        else if(currentEndpoint.method === 'PUT' || currentEndpoint.method === 'PATCH') methodBadge.addClass('bg-warning text-dark');
        else if(currentEndpoint.method === 'DELETE') methodBadge.addClass('bg-danger');

        $('#actionButtons').removeClass('d-none');
        
        // Generate Inputs
        const container = $('#dynamicInputs');
        container.empty();

        if(currentEndpoint.params && currentEndpoint.params.length > 0) {
            currentEndpoint.params.forEach(param => {
                const type = param.type || 'text';
                const required = param.required ? 'required' : '';
                const label = param.name + (param.isUrl ? ' (URL Param)' : '');
                const value = param.value || '';
                
                const inputHtml = `
                    <div class="form-floating form-floating-outline mb-3">
                        <input type="${type}" id="param_${param.name}" name="${param.name}" 
                               class="form-control" placeholder="${param.placeholder || ''}" 
                               value="${value}" ${required} data-is-url="${param.isUrl || false}">
                        <label for="param_${param.name}">${label}</label>
                    </div>
                `;
                container.append(inputHtml);
            });
        } else {
            container.append('<div class="alert alert-secondary mb-0">No parameters required. Click Send Request to test.</div>');
        }
    }

    function sendRequest() {
        if(!currentEndpoint) return;

        $('#jsonResponse').text('Loading...');
        $('#responseStatus').text('Sending...').removeClass().addClass('badge bg-secondary');

        const token = $('#apiToken').val();
        let finalUrl = currentEndpoint.url;
        let data = {};

        // Process Inputs
        $('#dynamicInputs input').each(function() {
            let name = $(this).attr('name');
            const val = $(this).val();
            const isUrl = $(this).data('is-url');

            if(isUrl) {
                finalUrl = finalUrl.replace(`{${name}}`, val);
            } else {
                if(val !== '') data[name] = val;
            }
        });

        const ajaxConfig = {
            url: finalUrl,
            type: currentEndpoint.method,
            dataType: 'json',
            headers: { 'Accept': 'application/json' },
            success: function(response, status, xhr) {
                $('#responseStatus').text(xhr.status + ' OK').removeClass().addClass('badge bg-success');
                $('#jsonResponse').text(JSON.stringify(response, null, 4));

                // Auto Save Token Login
                if (currentEndpoint.url.includes('/login') && response.data && response.data.token) {
                    saveToken(response.data.token);
                    alert('Login Berhasil! Token tersimpan.');
                }
            },
            error: function(xhr) {
                $('#responseStatus').text(xhr.status + ' ' + xhr.statusText).removeClass().addClass('badge bg-danger');
                try {
                    const json = JSON.parse(xhr.responseText);
                    $('#jsonResponse').text(JSON.stringify(json, null, 4));
                } catch(e) {
                    $('#jsonResponse').text(xhr.responseText);
                }
            }
        };

        if(currentEndpoint.auth) {
            if(!token) {
                alert('Token Required! Please Login first.');
                return;
            }
            ajaxConfig.headers['Authorization'] = 'Bearer ' + token;
        }

        if(currentEndpoint.method !== 'GET') {
            ajaxConfig.data = data;
        } else {
            // Append query string manually if not processed by jquery properly for GET
             if(Object.keys(data).length > 0) {
                 const queryString = $.param(data);
                 finalUrl += (finalUrl.includes('?') ? '&' : '?') + queryString;
                 ajaxConfig.url = finalUrl;
             }
        }

        $.ajax(ajaxConfig);
    }

    function clearConsole() {
        $('#jsonResponse').text('Ready...');
        $('#responseStatus').text('-');
    }

    function copyResponse() {
        const text = $('#jsonResponse').text();
        navigator.clipboard.writeText(text);
        // Visual feedback tooltip/toast bisa ditambahkan di sini
    }
</script>
@endsection