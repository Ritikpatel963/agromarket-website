<?php
$pageTitle = 'Blog Standard';
require_once __DIR__ . '/admin/config.php';
$blogSearch = $_GET['search'] ?? '';
if (!is_string($blogSearch)) {
    $blogSearch = '';
}
$blogSearch = trim(mb_substr($blogSearch, 0, 100));
$blogCategory = $_GET['category'] ?? '';
if (!is_string($blogCategory)) {
    $blogCategory = '';
}
$blogCategory = trim(mb_substr($blogCategory, 0, 100));
$requestedBlogSlug = $_GET['slug'] ?? '';
$showSelectedBlog = is_string($requestedBlogSlug) && trim($requestedBlogSlug) !== '';
$selectedBlogSlug = $showSelectedBlog ? trim($requestedBlogSlug) : '';
$selectedBlog = null;
$selectedBlogLoadError = false;
if ($showSelectedBlog && mb_strlen($selectedBlogSlug) > 200) {
    $selectedBlogSlug = '';
}

$fallbackBlogs = [
    [
        'title' => 'Change Is The Fertilizer That Accelerates The Growth Of Your Business.',
        'short_description' => 'Change is not a threat to be feared; it is an opportunity for growth and renewal. This landscape reminds us that with visionary any business can reap a golden harvest even in the most transitional times.',
        'content' => 'Change is not a threat to be feared; it is an opportunity for growth and renewal. This landscape reminds us that with visionary any business can reap a golden harvest even in the most transitional times.',
        'featured_image' => 'assets/img/inner-page/news/02.jpg',
        'published_at' => '2026-03-11',
        'author' => 'AgroMarket',
        'category_name' => 'Agriculture',
        'category_slug' => 'agriculture',
        'slug' => '',
    ],
    [
        'title' => 'Agriculture: The Lifeblood Of Nations And The Foundation Of Global Prosperity',
        'short_description' => 'This image reminds us that behind every meal is the hard work and love of farmers. Agriculture is not just a profession; it is a way of life, a tradition, and the foundation of our food security.',
        'content' => 'This image reminds us that behind every meal is the hard work and love of farmers. Agriculture is not just a profession; it is a way of life, a tradition, and the foundation of our food security.',
        'featured_image' => 'assets/img/inner-page/news/01.jpg',
        'published_at' => '2026-03-11',
        'author' => 'AgroMarket',
        'category_name' => 'Agriculture',
        'category_slug' => 'agriculture',
        'slug' => '',
    ],
    [
        'title' => 'Smart Farming Revolution: Pioneering The Future Of Agricultural Technology Food Production',
        'short_description' => 'Smart farming technology addresses critical challenges like labor shortages, increases crop yields through precision agriculture, and helps farmers manage larger areas more effectively.',
        'content' => 'Smart farming technology addresses critical challenges like labor shortages, increases crop yields through precision agriculture, and helps farmers manage larger areas more effectively.',
        'featured_image' => 'assets/img/inner-page/news/03.jpg',
        'published_at' => '2026-03-11',
        'author' => 'AgroMarket',
        'category_name' => 'Agriculture',
        'category_slug' => 'agriculture',
        'slug' => '',
    ],
];
$fallbackCategories = [
    ['name' => 'Agriculture', 'slug' => 'agriculture', 'post_count' => 8],
    ['name' => 'Vegetable Farming', 'slug' => 'vegetable-farming', 'post_count' => 2],
    ['name' => 'Economy Solution', 'slug' => 'economy-solution', 'post_count' => 10],
    ['name' => 'Harvests Innovations', 'slug' => 'harvests-innovations', 'post_count' => 15],
    ['name' => 'Organic Food', 'slug' => 'organic-food', 'post_count' => 12],
    ['name' => 'Fresh Vegetables', 'slug' => 'fresh-vegetables', 'post_count' => 7],
];
$fallbackRecentPosts = [
    ['title' => 'Fresh From the Farm: Organic Harvest', 'featured_image' => 'assets/img/inner-page/news/post-1.jpg', 'published_at' => '2026-03-26'],
    ['title' => 'Hands-On Farming Careful Crop Management', 'featured_image' => 'assets/img/inner-page/news/post-2.jpg', 'published_at' => '2026-03-26'],
    ['title' => "Farm Fresh Harvest: Connecting with Nature's", 'featured_image' => 'assets/img/inner-page/news/post-3.jpg', 'published_at' => '2026-03-26'],
];
$blogs = [];
$categories = $fallbackCategories;
$recentPosts = $fallbackRecentPosts;
$blogLoadError = false;
$blogsPerPage = 5;
$currentPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($currentPage === false) {
    $currentPage = 1;
}
$totalPages = 1;

try {
    $db = getDB();
    $categories = $db->query(
        "SELECT c.name, c.slug, COUNT(b.id) AS post_count
         FROM blog_categories c
         LEFT JOIN blogs b ON b.category_id = c.id AND b.status = 'published'
         WHERE c.status = 'active'
         GROUP BY c.id, c.name, c.slug
         ORDER BY c.name ASC"
    )->fetchAll();
    $recentPosts = $db->query(
        "SELECT title, slug, short_description, featured_image, published_at, created_at
         FROM blogs
         WHERE status = 'published'
         ORDER BY COALESCE(published_at, created_at) DESC, created_at DESC, id DESC
         LIMIT 3"
    )->fetchAll();

    $countConditions = ['b.status = :status'];
    $countParameters = ['status' => 'published'];
    if ($blogSearch !== '') {
        $countConditions[] = '(b.title LIKE :title_search OR b.short_description LIKE :description_search OR b.content LIKE :content_search OR c.name LIKE :category_name_search)';
        $searchValue = '%' . $blogSearch . '%';
        $countParameters['title_search'] = $searchValue;
        $countParameters['description_search'] = $searchValue;
        $countParameters['content_search'] = $searchValue;
        $countParameters['category_name_search'] = $searchValue;
    }
    if ($blogCategory !== '') {
        $countConditions[] = 'c.slug = :category_slug';
        $countParameters['category_slug'] = $blogCategory;
    }
    $countStatement = $db->prepare(
        "SELECT COUNT(*)
         FROM blogs b
         LEFT JOIN blog_categories c ON c.id = b.category_id
         WHERE " . implode(' AND ', $countConditions)
    );
    $countStatement->execute($countParameters);
    $totalBlogs = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalBlogs / $blogsPerPage));
    $currentPage = min($currentPage, $totalPages);

    $statement = $db->prepare(
        "SELECT b.title, b.slug, b.short_description, b.content, b.featured_image,
                b.author, b.published_at, b.created_at, c.name AS category_name,
                c.slug AS category_slug
         FROM blogs b
         LEFT JOIN blog_categories c ON c.id = b.category_id
         WHERE b.status = 'published'
         " . ($blogSearch !== ''
            ? 'AND (b.title LIKE :title_search OR b.short_description LIKE :description_search OR b.content LIKE :content_search OR c.name LIKE :category_name_search) '
            : '') . ($blogCategory !== '' ? 'AND c.slug = :category_slug ' : '') .
        "ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.created_at DESC, b.id DESC
         LIMIT :limit OFFSET :offset"
    );
    if ($blogSearch !== '') {
        $statement->bindValue(':title_search', $searchValue, PDO::PARAM_STR);
        $statement->bindValue(':description_search', $searchValue, PDO::PARAM_STR);
        $statement->bindValue(':content_search', $searchValue, PDO::PARAM_STR);
        $statement->bindValue(':category_name_search', $searchValue, PDO::PARAM_STR);
    }
    if ($blogCategory !== '') {
        $statement->bindValue(':category_slug', $blogCategory, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $blogsPerPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($currentPage - 1) * $blogsPerPage, PDO::PARAM_INT);
    $statement->execute();
    $blogs = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Public blog posts could not be loaded from MySQL.');
    $blogLoadError = true;
} catch (RuntimeException $exception) {
    error_log('Public blog posts could not be loaded: ' . $exception->getMessage());
    $blogLoadError = true;
}

if (empty($categories)) {
    $categories = $fallbackCategories;
}
if (empty($recentPosts)) {
    $recentPosts = $fallbackRecentPosts;
}

$usingFallbackBlogs = count($blogs) === 0 && $blogSearch === '' && $blogCategory === '';
if ($usingFallbackBlogs) {
    $blogs = $fallbackBlogs;
    $totalPages = 1;
    $currentPage = 1;
}

if ($showSelectedBlog && $selectedBlogSlug !== '') {
    try {
        $selectedBlogStatement = getDB()->prepare(
            "SELECT b.title, b.short_description, b.featured_image, b.author,
                    b.published_at, b.created_at, c.name AS category_name
             FROM blogs b
             LEFT JOIN blog_categories c ON c.id = b.category_id
             WHERE b.slug = :slug AND b.status = 'published'
             LIMIT 1"
        );
        $selectedBlogStatement->execute(['slug' => $selectedBlogSlug]);
        $selectedBlog = $selectedBlogStatement->fetch() ?: null;
    } catch (PDOException $exception) {
        error_log('Selected public blog could not be loaded from MySQL.');
        $selectedBlogLoadError = true;
    } catch (RuntimeException $exception) {
        error_log('Selected public blog could not be loaded.');
        $selectedBlogLoadError = true;
    }
} elseif ($showSelectedBlog) {
    http_response_code(404);
}

if ($showSelectedBlog) {
    $blogs = $selectedBlog ? [$selectedBlog] : [];
    $usingFallbackBlogs = false;
    $totalPages = 1;
    $currentPage = 1;
    if (!$selectedBlogLoadError && !$selectedBlog) {
        http_response_code(404);
    }
}

require_once 'includes/header.php';
?>

                <!-- Breadcrumb Section Start -->
                <div class="breadcrumb-wrapper bg-cover" style="background-image: url('assets/img/breadcrumb.png');">
                    <div class="top-image">
                        <img src="assets/img/breadcrumb-2.jpg" alt="img">
                    </div>
                    <div class="container">
                        <div class="page-heading">
                            <div class="breadcrumb-sub-title">
                                <h1 class="text-white wow fadeInUp" data-wow-delay=".3s">Blog Standard</h1>
                            </div>
                            <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                                <li>
                                    <a href="index.php">
                                        <i class="fa-solid fa-house"></i> Home
                                    </a>
                                </li>
                                <li>
                                    :
                                </li>
                                <li>
                                   Blog Standard
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
               
                <!-- Blogs-Details Section Start -->
                <section class="news-standard-section blog-index-section section-padding">
                    <div class="container">
                        <div class="news-standard-wrapper">
                            <div class="row g-4">
                                <div class="col-12 col-lg-8">
                                    <div class="news-standard-items">
                                        <div class="blog-listing-heading">
                                            <span>From the AgroMarket journal</span>
                                            <h2>Ideas for better growing</h2>
                                            <p>Practical insights, fresh perspectives, and stories from across agriculture.</p>
                                        </div>
                                        <?php if ($showSelectedBlog && $selectedBlogLoadError): ?>
                                            <p class="alert alert-warning" role="alert">
                                                This blog summary is temporarily unavailable. Please try again later.
                                            </p>
                                        <?php elseif ($showSelectedBlog && empty($blogs)): ?>
                                            <p class="alert alert-info" role="status">
                                                This published blog could not be found. <a href="blogs.php">Browse all blogs</a>.
                                            </p>
                                        <?php elseif ($blogLoadError): ?>
                                            <p class="alert alert-warning" role="status">
                                                Blog posts could not be loaded from the database. Showing sample posts instead.
                                            </p>
                                        <?php elseif ($usingFallbackBlogs): ?>
                                            <p class="alert alert-info" role="status">
                                                No published blog posts are available yet. Showing sample posts.
                                            </p>
                                        <?php elseif (($blogSearch !== '' || $blogCategory !== '') && empty($blogs)): ?>
                                            <p class="alert alert-info" role="status">
                                                No published blog posts matched the selected filters.
                                            </p>
                                        <?php endif; ?>
                                        <?php foreach ($blogs as $index => $blog): ?>
                                            <?php
                                            $image = trim((string) ($blog['featured_image'] ?? ''));
                                            if ($image === '') {
                                                $image = 'assets/img/inner-page/news/02.jpg';
                                            }
                                            $description = trim((string) ($blog['short_description'] ?? ''));
                                            $dateValue = $blog['published_at'] ?? $blog['created_at'] ?? null;
                                            $timestamp = $dateValue ? strtotime((string) $dateValue) : false;
                                            $displayDate = $timestamp === false ? '' : date('d F Y', $timestamp);
                                            $blogDetails = [
                                                'title' => (string) ($blog['title'] ?? ''),
                                                'image' => $image,
                                                'date' => $displayDate,
                                                'author' => (string) ($blog['author'] ?? ''),
                                                'category' => (string) ($blog['category_name'] ?? ''),
                                                'categorySlug' => (string) ($blog['category_slug'] ?? ''),
                                                'slug' => (string) ($blog['slug'] ?? ''),
                                                'description' => $description,
                                                'content' => (string) ($blog['content'] ?? ''),
                                            ];
                                            $blogDetailsJson = json_encode(
                                                $blogDetails,
                                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                            );
                                            ?>
                                            <article class="news-card-items-4 blog-listing-card<?php echo $index === count($blogs) - 1 ? ' mb-0' : ''; ?>">
                                                <div class="news-image">
                                                    <img src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
                                                        alt="<?php echo htmlspecialchars((string) $blog['title'], ENT_QUOTES, 'UTF-8'); ?>">
                                                </div>
                                                <div class="news-content">
                                                    <ul class="date-list">
                                                        <?php if ($displayDate !== ''): ?>
                                                            <li>
                                                                <i class="fa-solid fa-calendar-days"></i>
                                                                <?php echo htmlspecialchars($displayDate, ENT_QUOTES, 'UTF-8'); ?>
                                                            </li>
                                                        <?php endif; ?>
                                                    </ul>
                                                    <h2><?php echo htmlspecialchars((string) $blog['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                                    <?php if ($description !== ''): ?>
                                                        <p><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></p>
                                                    <?php endif; ?>
                                                    <?php if ($showSelectedBlog): ?>
                                                        <a href="blogs.php" class="theme-btn theme-btn-3 blog-read-more">
                                                            Back to all blogs <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button type="button" class="theme-btn theme-btn-3 blog-read-more"
                                                            data-blog="<?php echo htmlspecialchars($blogDetailsJson ?: '{}', ENT_QUOTES, 'UTF-8'); ?>">
                                                            Read full story <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                        <?php if (!$usingFallbackBlogs && $totalPages > 1): ?>
                                            <nav class="page-nav-wrap text-center" aria-label="Blog pages">
                                                <ul>
                                                    <?php if ($currentPage > 1): ?>
                                                        <li>
                                                            <a class="page-numbers" href="?<?php echo $blogSearch !== '' ? 'search=' . rawurlencode($blogSearch) . '&amp;' : ''; ?><?php echo $blogCategory !== '' ? 'category=' . rawurlencode($blogCategory) . '&amp;' : ''; ?>page=<?php echo $currentPage - 1; ?>" aria-label="Previous page">
                                                                <i class="fa-solid fa-arrow-up-left" aria-hidden="true"></i>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                                                        <li<?php echo $page === $currentPage ? ' class="active"' : ''; ?>>
                                                            <a class="page-numbers" href="?<?php echo $blogSearch !== '' ? 'search=' . rawurlencode($blogSearch) . '&amp;' : ''; ?><?php echo $blogCategory !== '' ? 'category=' . rawurlencode($blogCategory) . '&amp;' : ''; ?>page=<?php echo $page; ?>"<?php echo $page === $currentPage ? ' aria-current="page"' : ''; ?>>
                                                                <?php echo sprintf('%02d', $page); ?>
                                                            </a>
                                                        </li>
                                                    <?php endfor; ?>
                                                    <?php if ($currentPage < $totalPages): ?>
                                                        <li>
                                                            <a class="page-numbers" href="?<?php echo $blogSearch !== '' ? 'search=' . rawurlencode($blogSearch) . '&amp;' : ''; ?><?php echo $blogCategory !== '' ? 'category=' . rawurlencode($blogCategory) . '&amp;' : ''; ?>page=<?php echo $currentPage + 1; ?>" aria-label="Next page">
                                                                <i class="fa-solid fa-arrow-up-right" aria-hidden="true"></i>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </nav>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-12">
                                    <div class="main-sideber blog-sidebar sticky-style">
                                        <div class="single-sideber-widget">
                                            <div class="widget-title">
                                                <h3>Search</h3>
                                            </div>
                                            <div class="search-widget">
                                                <form action="blogs.php" method="get" role="search">
                                                    <label class="visually-hidden" for="blogSidebarSearch">Search blog posts or categories</label>
                                                    <input id="blogSidebarSearch" type="search" name="search"
                                                        value="<?php echo htmlspecialchars($blogSearch, ENT_QUOTES, 'UTF-8'); ?>"
                                                        placeholder="Search posts or categories...">
                                                    <?php if ($blogCategory !== ''): ?>
                                                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($blogCategory, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php endif; ?>
                                                    <button type="submit" aria-label="Search blog posts"><i class="fa-solid fa-magnifying-glass"></i></button>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Product Categories Start -->
                                        <div class="single-sideber-widget">
                                            <div class="widget-title">
                                                <h3>Categories</h3>
                                            </div>
                                            <ul class="category-list">
                                                <?php foreach ($categories as $category): ?>
                                                    <li<?php echo $blogCategory === (string) $category['slug'] ? ' class="active"' : ''; ?>>
                                                        <a href="blogs.php?category=<?php echo rawurlencode((string) $category['slug']); ?>">
                                                            <?php echo htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </a>
                                                        <span>(<?php echo (int) $category['post_count']; ?>)</span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <div class="single-sideber-widget">
                                            <div class="widget-title">
                                                <h3>Recent Post</h3>
                                            </div>
                                            <div class="recent-post-area">
                                                <?php foreach ($recentPosts as $recentPost): ?>
                                                    <?php
                                                    $recentTitle = (string) ($recentPost['title'] ?? '');
                                                    $recentImage = trim((string) ($recentPost['featured_image'] ?? ''));
                                                    if ($recentImage === '') {
                                                        $recentImage = 'assets/img/inner-page/news/post-1.jpg';
                                                    }
                                                    $recentDateValue = $recentPost['published_at'] ?? $recentPost['created_at'] ?? null;
                                                    $recentTimestamp = $recentDateValue ? strtotime((string) $recentDateValue) : false;
                                                    $recentDate = $recentTimestamp === false ? '' : date('F j, Y', $recentTimestamp);
                                                    ?>
                                                    <div class="recent-items">
                                                        <a class="recent-thumb" href="blogs.php?search=<?php echo rawurlencode($recentTitle); ?>" tabindex="-1" aria-hidden="true">
                                                            <img src="<?php echo htmlspecialchars($recentImage, ENT_QUOTES, 'UTF-8'); ?>"
                                                                alt="" loading="lazy">
                                                        </a>
                                                        <div class="recent-content">
                                                            <h4>
                                                                <a href="blogs.php?search=<?php echo rawurlencode($recentTitle); ?>">
                                                                    <?php echo htmlspecialchars($recentTitle, ENT_QUOTES, 'UTF-8'); ?>
                                                                </a>
                                                            </h4>
                                                            <?php if ($recentDate !== ''): ?>
                                                                <time datetime="<?php echo htmlspecialchars(date('Y-m-d', (int) $recentTimestamp), ENT_QUOTES, 'UTF-8'); ?>">
                                                                    <?php echo htmlspecialchars($recentDate, ENT_QUOTES, 'UTF-8'); ?>
                                                                </time>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="single-sideber-widget mb-0">
                                            <div class="widget-title">
                                                <h3>Popular Tags</h3>
                                            </div>
                                            <div class="tagcloud">
                                                <a href="privacy.php">Agriculture</a>     
                                                <a href="privacy.php">dairy</a>
                                                <a href="privacy.php">food</a>
                                                <a href="privacy.php">organic</a>
                                                <a href="privacy.php">ego</a>
                                                <a href="privacy.php">Focus</a>
                                                <a href="privacy.php">Harvest</a>
                                                <a href="privacy.php">Farming</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

<dialog class="public-blog-lightbox" id="publicBlogLightbox" aria-labelledby="publicBlogTitle">
    <article class="public-blog-dialog">
        <header class="public-blog-dialog-header">
            <h2 id="publicBlogTitle"></h2>
            <button type="button" class="public-blog-close" data-blog-close aria-label="Close blog details">&times;</button>
        </header>
        <div class="public-blog-dialog-body">
            <img class="public-blog-dialog-image" id="publicBlogImage" alt="">
            <dl class="public-blog-meta">
                <div><dt>Published</dt><dd id="publicBlogDate"></dd></div>
                <div><dt>Author</dt><dd id="publicBlogAuthor"></dd></div>
                <div><dt>Category</dt><dd><a id="publicBlogCategory" href="blogs.php"></a></dd></div>
            </dl>
            <section class="public-blog-detail-section">
                <h3>Summary</h3>
                <p id="publicBlogDescription"></p>
            </section>
            <section class="public-blog-detail-section">
                <h3>Full story</h3>
                <div id="publicBlogContent" class="public-blog-content"></div>
            </section>
        </div>
        <footer class="public-blog-dialog-footer">
            <button type="button" class="theme-btn theme-btn-3" data-blog-close>Close</button>
        </footer>
    </article>
</dialog>

<?php require_once 'includes/footer.php'; ?>
