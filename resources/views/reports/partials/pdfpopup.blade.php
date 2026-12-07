<!-- Modal -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title" id="modal-label">Share PDF</h6>
                <button type="button" class="close d-flex align-items-center justify-content-center width-12 height-14" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" class="d-flex align-items-center"><svg xmlns="http://www.w3.org/2000/svg" class="fill-current width-4 height-4" viewBox="0 0 16 16">
                            <rect width="16" height="16" style="fill:none"></rect>
                            <path d="M9.41,8l5.3-5.29a1,1,0,1,0-1.42-1.42L8,6.59,2.71,1.29A1,1,0,0,0,1.29,2.71L6.59,8l-5.3,5.29a1,1,0,0,0,0,1.42,1,1,0,0,0,1.42,0L8,9.41l5.29,5.3a1,1,0,0,0,1.42,0,1,1,0,0,0,0-1.42Z"></path>
                        </svg></span>
                </button>
            </div>
            <form id="pdfForm" method="POST" action="{{ route('reports.sharepdf') }}">
                <div class="position-absolute top-0 right-0 bottom-0 left-0 align-items-center justify-content-center custom_loader" style="display: none;">
                    <span role="status" class=" spinner-border width-8 height-8"></span>
                </div>
                <div class="modal-body py-0">

                    @csrf
                    <input type="hidden" name="report_id" value="">
                    <input type="hidden" name="spermission" value=""> 
                    @if ($userlist->isEmpty())
                    <p>No users found.</p>
                    @else
                    <div class="my-3 signuserid_data">
                        <label for="signuserid_data" class="form-label">Select Signature User:</label>
                        <select name="signuserid" id="signuserid_data" class="form-control">
                            <option value="">-- Select a User --</option>
                            @foreach ($userlist as $user)
                            @if($user->trashed())
                            @elseif(!$user->email_verified_at)
                            @else
                            <option value="{{ $user->id }}" data-name="{{ $user->name }}">
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                            @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="my-3">
                        <label for="user" class="form-label">Select Users to share:</label>
                        <select name="user_id" id="user" class="form-control">
                            <option value="">-- Select a User --</option>

                            @foreach ($userlist as $user)
                            @if($user->trashed())
                            @elseif(!$user->email_verified_at)
                            @else
                            <option value="{{ $user->email }}" data-name="{{ $user->name }}">
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                            @endif
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="my-3 email_input">
                        <label for="email" class="form-label">Enter email addresses (comma separated):</label>
                        <textarea class="form-control" id="emails" name="emails"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Share PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    'use strict';
    window.addEventListener('DOMContentLoaded', function() {

     
        $('#user').change(function() {
            var selectedEmail = $(this).val(); // Get the selected email value
            var emailInput = $('#emails'); // Get the email input field

            // If an email is selected (and not an empty option)
            if (selectedEmail) {
                var currentEmails = emailInput.val().split(',').map(function(email) {
                    return email.trim(); // Remove extra spaces
                });

                // Check if the selected email is already in the field
                if ($.inArray(selectedEmail, currentEmails) === -1) {
                    // If the field is not empty, append with a comma; otherwise, set the value directly
                    if (emailInput.val()) {
                        emailInput.val(emailInput.val() + ',' + selectedEmail);
                    } else {
                        emailInput.val(selectedEmail);
                    }
                }
            }
        });

        // Optional: Close modal on form submit
        $(document).on('click', 'button[data-bs-target="#shareModal"]', function() {
            // Show the modal when the button is clicked (this is implicit with Bootstrap's `data-bs-toggle="modal"`)
            var modal = new bootstrap.Modal(document.getElementById('shareModal'));
            $('input[name="report_id"]').val($(this).data("reportid")); 
            if($(this).data("signuser") != "0"){
                $('select[name="signuserid"]').val($(this).data("signuser"));  
            }else{
                $('select[name="signuserid"]').val("{{ Auth::user()->id }}"); 
                $('select[name="signuserid"]').trigger("change");
            }
            $('input[name="spermission"]').val($(this).data("spermission"));  
            if($(this).data("spermission") == "1"){
                if($('.signuserid_data').hasClass("d-none")){
                    $('.signuserid_data').removeClass("d-none")
                }
            }else{
                if($('.signuserid_data').hasClass("d-none")){
                }else{
                    $('.signuserid_data').addClass("d-none")
                }
            }
            modal.show(); // Ensure the modal is shown when the button is clicked
        });

        // When the form is submitted
        $(document).on('submit', '.modal.show #pdfForm', function(event) {
            event.preventDefault(); // Prevent default form submission
            // Get email addresses from the form input
            var emails = $('#emails').val().trim();
            var report_id = $('input[name="report_id"]').val().trim(); 
            $('.email_input .invalid-feedback').remove();
            // Check if email field is empty
            if (!emails) {
                $('.email_input').append('<span class="invalid-feedback">Please enter email addresses.</span>');
                $('.email_input .invalid-feedback').show();
            } else {

                // Prepare data for AJAX request
                var formData = {
                    _token: $('input[name="_token"]').val(), // CSRF token
                    emails: emails,
                    report_id: report_id, 
                };

                var formActionUrl = $('#pdfForm').attr('action');
                // Perform AJAX request
                $.ajax({
                    url: formActionUrl,
                    method: 'POST',
                    data: formData,
                    beforeSend: function() { // Called before the request is sent
                        jQuery('.custom_loader').css('display', 'flex')
                    },
                    success: function(response) {
                        // Handle success
                        if (response.success) {
                            jQuery('#shareModal button[data-dismiss="modal"]').trigger('click');
                            $('#emails').val(''); // Get the email input field
                            if (jQuery('.shared_sucess').length == 0) {
                                $('nav[aria-label="breadcrumb"] ~ .d-flex').after('<div class="alert alert-success shared_sucess" role="alert">PDF shared successfully!</div>');
                            }
                        } else {
                            $('.email_input').append('<span class="invalid-feedback">' + response.message + '</span>');
                            $('.email_input .invalid-feedback').show();
                        }
                        jQuery('.custom_loader').hide();
                    },
                    error: function(xhr) {
                        // Handle error
                        var errorMessage = xhr.responseJSON.error || 'An error occurred. Please try again.';
                        $('.email_input').append('<span class="invalid-feedback">' + errorMessage + '</span>');
                        $('.email_input .invalid-feedback').show();
                        jQuery('.custom_loader').hide();
                    }
                });
            }
        });

        $(document).on('change','select[name="signuserid"]',function() {
            let selectedUSerid = $(this).val();
            var report_id = $('input[name="report_id"]').val().trim();  
            var formData = {
                    _token: $('input[name="_token"]').val(), // CSRF token 
                    report_id: report_id,
                    signuserid:selectedUSerid,
                };
            $.ajax({
                url: "/reports/spermission",
                method: 'POST',
                data: formData,
                beforeSend: function() { // Called before the request is sent
                    jQuery('.custom_loader').css('display', 'flex')
                },
                success: function(response) {
                    // Handle success
                    jQuery('.custom_loader').hide();
                },
                error: function(xhr) {
                    // Handle error
                    var errorMessage = xhr.responseJSON.error || 'An error occurred. Please try again.';
                    $('.email_input').append('<span class="invalid-feedback">' + errorMessage + '</span>');
                    $('.email_input .invalid-feedback').show();
                    jQuery('.custom_loader').hide();
                }
            });
        });
    });
</script>