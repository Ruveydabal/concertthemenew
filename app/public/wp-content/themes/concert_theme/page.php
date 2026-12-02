
<?php get_header(); ?>

<main class="page-content">

    <?php
    // Haalt huidige pagina op 
    while (have_posts()) : the_post();
    ?>

        <!-- Toont titel -->
        <h1><?php the_title(); ?></h1>

        <?php
        // Toont inhoud van pagina.
        the_content();
        ?>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>
