<?php
// Test script to verify forum post creation

echo "=== Testing Forum Post Creation ===\n\n";

// Check if required files exist
$files = [
    'src/Form/ForumPostType.php',
    'src/Controller/ForumController.php',
    'templates/forum_new.html.twig',
    'templates/forum.html.twig',
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists\n";
    } else {
        echo "✗ $file NOT FOUND\n";
    }
}

echo "\n=== Checking Form Configuration ===\n";

// Check ForumPostType
if (file_exists('src/Form/ForumPostType.php')) {
    $content = file_get_contents('src/Form/ForumPostType.php');
    
    if (strpos($content, "postTitle") !== false) {
        echo "✓ postTitle field configured\n";
    }
    if (strpos($content, "postContent") !== false) {
        echo "✓ postContent field configured\n";
    }
    if (strpos($content, "community") !== false) {
        echo "✓ community field configured\n";
    }
    if (strpos($content, "NotBlank") !== false) {
        echo "✓ NotBlank constraints present\n";
    }
    if (strpos($content, "Length") !== false) {
        echo "✓ Length constraints present\n";
    }
}

echo "\n=== Checking Controller ===\n";

if (file_exists('src/Controller/ForumController.php')) {
    $content = file_get_contents('src/Controller/ForumController.php');
    
    if (strpos($content, "form->handleRequest") !== false) {
        echo "✓ Form handleRequest present\n";
    }
    if (strpos($content, "form->isSubmitted") !== false) {
        echo "✓ Form isSubmitted check present\n";
    }
    if (strpos($content, "form->isValid") !== false) {
        echo "✓ Form isValid check present\n";
    }
    if (strpos($content, "addFlash('sweetalert'") !== false) {
        echo "✓ SweetAlert flash message present\n";
    }
}

echo "\n=== Checking Templates ===\n";

if (file_exists('templates/forum_new.html.twig')) {
    $content = file_get_contents('templates/forum_new.html.twig');
    
    if (strpos($content, "form_start") !== false) {
        echo "✓ form_start present in forum_new.html.twig\n";
    }
    if (strpos($content, "form_errors") !== false) {
        echo "✓ form_errors present in forum_new.html.twig\n";
    }
    if (strpos($content, "app_forum_submit") !== false) {
        echo "✓ Form action set to app_forum_submit\n";
    }
}

if (file_exists('templates/forum.html.twig')) {
    $content = file_get_contents('templates/forum.html.twig');
    
    if (strpos($content, "app.flashes('sweetalert')") !== false) {
        echo "✓ SweetAlert flash handling present in forum.html.twig\n";
    }
    if (strpos($content, "showSuccess") !== false) {
        echo "✓ showSuccess function call present\n";
    }
}

echo "\n=== Test Complete ===\n";
echo "\nTo test manually:\n";
echo "1. Go to http://127.0.0.1:8000/forum/new\n";
echo "2. Fill in the form with valid data (title: 'Test Post', content: 'This is a test post with enough characters')\n";
echo "3. Click 'Publier le post'\n";
echo "4. Check if you see a SweetAlert success message\n";
