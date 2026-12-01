<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User directory</title>
<link rel="stylesheet" href="<?= esc_url($asset . 'directory.css') ?>">
<script defer src="<?= esc_url($asset . 'directory.js') ?>"></script>
</head>
<body>
<main id="directory" data-ajax="<?= esc_url($ajax) ?>">
    <h1>User directory</h1>
    <p>Explore the public JSONPlaceholder demonstration users.</p>
    <?php if ($failed) : ?>
        <p role="alert">Directory temporarily unavailable. Please try again later.</p>
    <?php else : ?>
        <div class="table-wrap">
        <table>
            <caption>Available users</caption>
            <thead><tr><th scope="col">ID</th><th scope="col">Name</th><th scope="col">Username</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user) : ?>
                <tr>
                <?php foreach (['id', 'name', 'username'] as $column) : ?>
                    <td><a href="<?= esc_url(add_query_arg(['action' => 'assessment_directory_user', 'id' => $user['id']], $ajax)) ?>" data-user-id="<?= esc_attr((string) $user['id']) ?>"><?= esc_html((string) $user[$column]) ?></a></td>
                <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
    <p id="status" role="status" aria-live="polite"></p>
    <section id="details" aria-labelledby="details-title" hidden>
        <h2 id="details-title">User details</h2>
        <dl id="fields"></dl>
    </section>
</main>
</body>
</html>
