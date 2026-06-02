


jQuery(document).ready(function($) {

 // Listen for a click on our like button
 $('.like-btn').on('click', function(e) {
 e.preventDefault();
 var $button = $(this);
 var currentLikes = parseInt($button.data('likes'));
 // Disable button temporarily to prevent spam clicks
 $button.prop('disabled', true);
 // Prepare the payload data for the WordPress AJAX API
 var data = {
 action: 'my_like_action', // Matches the hook name in PHP
 security: myplugin_ajax.nonce, // Grabs the secure token passed by PHP
 current_likes: currentLikes // The current amount of likes
 };
 // Send the asynchronous POST request to the server
 $.post(myplugin_ajax.ajax_url, data, function(response) {
 if (response.success) {
 // Update the button HTML and data attribute with the new count
 $button.data('likes', response.data.new_likes);
 $button.find('.like-count').text(response.data.new_likes);

 // Show a friendly success message to the user
 $('.like-message').text(response.data.message).fadeOut(3000);
 } else {
 alert('Something went wrong. Please try again.');
 $button.prop('disabled', false);
 }
 });
 });
});
