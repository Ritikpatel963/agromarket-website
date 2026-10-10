<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Blog Posts';
$activePage = 'blogs';
$db = getDB();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete'])) {
    requireValidCsrfToken();
    $id = is_string($_POST['id'] ?? null) ? trim($_POST['id']) : '';
    if ($id !== '' && !isAdminId($id)) {
        http_response_code(400);
        exit('Invalid blog post identifier.');
    }
    $title = trim($_POST['title'] ?? '');
    $slug = strtolower(trim($_POST['slug'] ?? ''));
    if ($slug === '') {
        $slug = $title;
    }
    $slug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-'), 0, 200);
    $category_id = is_string($_POST['category_id'] ?? null) ? trim($_POST['category_id']) : '';
    if ($category_id !== '' && !isAdminId($category_id)) {
        http_response_code(400);
        exit('Invalid blog category.');
    }
    $category_id = $category_id === '' ? null : $category_id;
    $short_description = trim($_POST['short_description'] ?? '');
    $content_text = $_POST['content'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $author = $_SESSION['admin_name'] ?? 'Admin';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $seo_title = trim($_POST['seo_title'] ?? '');
    $seo_description = trim($_POST['seo_description'] ?? '');
    $seo_keywords = trim($_POST['seo_keywords'] ?? '');
    if (!in_array($status, ['draft', 'published', 'archived'], true)) {
        http_response_code(400);
        exit('Invalid blog status.');
    }

    $featured_image = '';
    if ($id !== '') {
        $statement = $db->prepare('SELECT id, featured_image, published_at FROM blogs WHERE id = :id');
        $statement->execute(['id' => $id]);
        $existingPost = $statement->fetch();
        if (!$existingPost) {
            http_response_code(404);
            exit('Blog post not found.');
        }
        $featured_image = $existingPost['featured_image'] ?? '';
    }
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = $_FILES['image'];
        $imageInfo = $upload['error'] === UPLOAD_ERR_OK ? getimagesize($upload['tmp_name']) : false;
        $mimeType = $imageInfo['mime'] ?? '';
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024 || !isset($extensions[$mimeType])) {
            $errorMessage = 'Choose a JPEG, PNG, or WebP image smaller than 5 MB.';
        } else {
            $targetDir = __DIR__ . '/../assets/img/blog/uploads';
            if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new RuntimeException('The blog image upload directory could not be created.');
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
            if (!move_uploaded_file($upload['tmp_name'], $targetDir . DIRECTORY_SEPARATOR . $fileName)) {
                throw new RuntimeException('The uploaded blog image could not be saved.');
            }
            $featured_image = 'assets/img/blog/uploads/' . $fileName;
        }
    }

    if (!isset($errorMessage) && $title === '') {
        $errorMessage = 'A blog title is required.';
    }
    if (!isset($errorMessage) && $slug === '') {
        $errorMessage = 'The title or slug must contain letters or numbers.';
    }
    if (!isset($errorMessage) && $id === '' && $featured_image === '') {
        $errorMessage = 'A featured image is required for a new blog post.';
    }
    if (!isset($errorMessage) && $id !== '') {
        $statement = $db->prepare(
            'UPDATE blogs
             SET title = :title, slug = :slug, category_id = :category_id,
                 short_description = :short_description, content = :content,
                 featured_image = :featured_image, status = :status,
                 is_featured = :is_featured, seo_title = :seo_title,
                 seo_description = :seo_description, seo_keywords = :seo_keywords,
                 updated_at = UTC_TIMESTAMP(),
                 published_at = CASE
                     WHEN :is_published = 1 THEN COALESCE(published_at, UTC_TIMESTAMP())
                     ELSE NULL
                 END
             WHERE id = :id'
        );
        $statement->execute([
            'title' => $title,
            'slug' => $slug,
            'category_id' => $category_id,
            'short_description' => $short_description,
            'content' => $content_text,
            'featured_image' => $featured_image,
            'status' => $status,
            'is_featured' => $is_featured,
            'seo_title' => $seo_title,
            'seo_description' => $seo_description,
            'seo_keywords' => $seo_keywords,
            'is_published' => $status === 'published' ? 1 : 0,
            'id' => $id,
        ]);
        $successMessage = $statement->rowCount() > 0
            ? 'Blog post updated successfully.'
            : 'The selected blog post was not found.';
    } elseif (!isset($errorMessage)) {
        $statement = $db->prepare(
            'INSERT INTO blogs
                (id, title, slug, category_id, short_description, content, featured_image,
                 status, author, is_featured, created_at, updated_at, published_at,
                 seo_title, seo_description, seo_keywords)
             VALUES
                (:id, :title, :slug, :category_id, :short_description, :content, :featured_image,
                 :status, :author, :is_featured, UTC_TIMESTAMP(), UTC_TIMESTAMP(),
                 CASE WHEN :is_published = 1 THEN UTC_TIMESTAMP() ELSE NULL END,
                 :seo_title, :seo_description, :seo_keywords)'
        );
        $statement->execute([
            'id' => newAdminId(),
            'title' => $title,
            'slug' => $slug,
            'category_id' => $category_id,
            'short_description' => $short_description,
            'content' => $content_text,
            'featured_image' => $featured_image,
            'status' => $status,
            'author' => $author,
            'is_featured' => $is_featured,
            'is_published' => $status === 'published' ? 1 : 0,
            'seo_title' => $seo_title,
            'seo_description' => $seo_description,
            'seo_keywords' => $seo_keywords,
        ]);
        $successMessage = "Blog post created successfully.";
    }
}

// Handle Delete
if (isset($_POST['delete'])) {
    requireValidCsrfToken();
    $id = is_string($_POST['delete']) ? trim($_POST['delete']) : '';
    if (!isAdminId($id)) {
        http_response_code(400);
        exit('Invalid blog post identifier.');
    }
    $statement = $db->prepare('DELETE FROM blogs WHERE id = :id');
    $statement->execute(['id' => $id]);
    $successMessage = $statement->rowCount() > 0
        ? 'Blog post deleted successfully.'
        : 'The selected blog post was not found.';
}

$categories = $db->query('SELECT id, name FROM blog_categories ORDER BY name ASC')->fetchAll();
$blogs = $db->query(
    'SELECT b.*, c.name AS category_name
     FROM blogs b
     LEFT JOIN blog_categories c ON c.id = b.category_id
     ORDER BY b.created_at DESC'
)->fetchAll();

ob_start();

if (isset($_GET['action']) && ($_GET['action'] === 'create' || $_GET['action'] === 'edit')):
    $post = ['id' => '', 'title' => '', 'slug' => '', 'category_id' => '', 'short_description' => '', 'content' => '', 'featured_image' => '', 'status' => 'draft', 'is_featured' => 0, 'seo_title' => '', 'seo_description' => '', 'seo_keywords' => ''];
    if ($_GET['action'] === 'edit' && isset($_GET['id'])) {
        $editId = is_string($_GET['id']) ? trim($_GET['id']) : '';
        if (!isAdminId($editId)) {
            http_response_code(400);
            exit('Invalid blog post identifier.');
        }
        $statement = $db->prepare('SELECT * FROM blogs WHERE id = :id');
        $statement->execute(['id' => $editId]);
        $post = $statement->fetch() ?: $post;
    }
    ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-edit me-2"></i> <?php echo $post['id'] !== '' ? 'Edit' : 'Create'; ?> Blog Post</span>
            <a href="<?php echo htmlspecialchars(adminUrl('blogs.php')); ?>" class="btn btn-sm btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <form method="POST" action="<?php echo htmlspecialchars(adminUrl('blogs.php')); ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($post['id']); ?>">

                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" required
                                value="<?php echo htmlspecialchars($post['title']); ?>" id="blogTitle">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Slug (Optional)</label>
                            <input type="text" name="slug" class="form-control"
                                value="<?php echo htmlspecialchars($post['slug']); ?>" id="blogSlug">
                            <small class="text-muted">Leave empty to auto-generate</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Short Description</label>
                            <textarea name="short_description" class="form-control" rows="2"
                                required><?php echo htmlspecialchars($post['short_description']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Content</label>
                            <textarea name="content" id="editor" class="form-control"
                                rows="10"><?php echo htmlspecialchars($post['content']); ?></textarea>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header bg-light">
                                <i class="fas fa-search me-2"></i> SEO Settings
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">SEO Title</label>
                                    <input type="text" name="seo_title" class="form-control"
                                        value="<?php echo htmlspecialchars($post['seo_title']); ?>"
                                        placeholder="Leave empty to use blog title">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">SEO Description</label>
                                    <textarea name="seo_description" class="form-control" rows="3"
                                        placeholder="Brief summary for search engines"><?php echo htmlspecialchars($post['seo_description']); ?></textarea>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label">SEO Keywords</label>
                                    <input type="text" name="seo_keywords" class="form-control"
                                        value="<?php echo htmlspecialchars($post['seo_keywords']); ?>"
                                        placeholder="keyword1, keyword2, keyword3">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['id']); ?>" <?php echo ($post['category_id'] ?? '') === $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Featured Image</label>
                            <?php if ($post['featured_image']): ?>
                                <div class="mb-2">
                                    <img src="../<?php echo htmlspecialchars($post['featured_image']); ?>" class="img-thumbnail"
                                        style="max-height: 150px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" class="form-control" <?php echo $post['id'] !== '' ? '' : 'required'; ?>>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?php echo $post['status'] === 'draft' ? 'selected' : ''; ?>>Draft
                                </option>
                                <option value="published" <?php echo $post['status'] === 'published' ? 'selected' : ''; ?>>
                                    Published</option>
                                <option value="archived" <?php echo $post['status'] === 'archived' ? 'selected' : ''; ?>>
                                    Archived</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" <?php echo $post['is_featured'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="isFeatured">Featured Post</label>
                            </div>
                        </div>
                        <hr>
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-save me-1"></i> Save Blog Post
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
    <script>
        CKEDITOR.replace('editor');

        document.getElementById('blogTitle').addEventListener('input', function () {
            if (!document.getElementById('blogSlug').value || document.getElementById('blogSlug').getAttribute('data-auto') === 'true') {
                const slug = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
                document.getElementById('blogSlug').value = slug;
                document.getElementById('blogSlug').setAttribute('data-auto', 'true');
            }
        });
    </script>

<?php else: ?>

    <style>
        .blog-detail-row {
            cursor: pointer;
            transition: background-color 160ms ease;
        }
        .blog-detail-row:hover {
            background-color: #f4fbf6;
        }
        .blog-detail-row:focus {
            outline: 2px solid #27ae60;
            outline-offset: -2px;
        }
        .blog-detail-lightbox {
            width: min(980px, calc(100% - 2rem));
            max-width: none;
            max-height: calc(100% - 2rem);
            padding: 0;
            border: 0;
            border-radius: 1rem;
            overflow: hidden;
            color: #25312a;
            background: #fff;
            box-shadow: 0 2rem 5rem rgba(15, 23, 42, 0.3);
            animation: blog-detail-enter 180ms ease-out;
        }
        .blog-detail-lightbox::backdrop {
            background: rgba(16, 27, 20, 0.5);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .blog-detail-lightbox .modal-content {
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 2rem);
            border: 0;
            border-radius: 0;
        }
        .blog-detail-lightbox .modal-body {
            padding: 1.75rem;
            overflow-y: auto;
        }
        .blog-detail-lightbox .modal-header {
            align-items: flex-start;
            gap: 1rem;
            padding: 1.5rem 1.75rem;
            border-bottom: 1px solid #e8eee9;
            background: linear-gradient(135deg, #f3fbf5, #fff 75%);
        }
        .blog-detail-heading {
            min-width: 0;
        }
        .blog-detail-eyebrow {
            display: block;
            margin-bottom: 0.35rem;
            color: #25864c;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        .blog-detail-lightbox .modal-title {
            margin: 0;
            color: #1d2c22;
            font-size: clamp(1.2rem, 2.4vw, 1.65rem);
            font-weight: 700;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }
        .blog-detail-lightbox .btn-close {
            flex: 0 0 auto;
            padding: 0.7rem;
            border-radius: 50%;
            background-color: #e8f3eb;
            opacity: 0.8;
        }
        .blog-detail-lightbox .btn-close:hover {
            background-color: #d8ebdd;
            opacity: 1;
        }
        .blog-detail-image {
            display: none;
            width: 100%;
            max-height: 340px;
            object-fit: cover;
            border-radius: 0.75rem;
            background: #f1f5f2;
            box-shadow: 0 0.5rem 1.5rem rgba(25, 55, 35, 0.1);
        }
        .blog-detail-meta {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
            margin: 0 0 1.75rem;
        }
        .blog-detail-meta > div {
            min-width: 0;
            padding: 0.85rem 1rem;
            border: 1px solid #e8eee9;
            border-radius: 0.65rem;
            background: #f8faf8;
        }
        .blog-detail-meta dt {
            margin-bottom: 0.3rem;
            color: #77827a;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .blog-detail-meta dd {
            margin: 0;
            color: #26362b;
            font-size: 0.92rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }
        .blog-detail-section {
            margin-top: 1.5rem;
        }
        .blog-detail-section h3 {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0 0 0.7rem;
            color: #26362b;
            font-size: 0.95rem;
            font-weight: 700;
        }
        .blog-detail-section h3::before {
            width: 0.25rem;
            height: 1rem;
            border-radius: 1rem;
            background: #2ecc71;
            content: "";
        }
        .blog-detail-description,
        .blog-detail-content {
            color: #4b5a50;
            font-size: 0.95rem;
            line-height: 1.75;
        }
        .blog-detail-description {
            margin: 0;
            padding: 1rem 1.1rem;
            border-left: 3px solid #2ecc71;
            border-radius: 0 0.5rem 0.5rem 0;
            background: #f5faf6;
        }
        .blog-detail-content {
            min-height: 3rem;
            padding: 1.1rem 1.2rem;
            border: 1px solid #e8eee9;
            border-radius: 0.65rem;
            background: #fff;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .blog-detail-lightbox .modal-footer {
            gap: 0.6rem;
            padding: 1rem 1.75rem;
            border-top: 1px solid #e8eee9;
            background: #fbfcfb;
        }
        .blog-detail-lightbox .modal-footer .btn {
            min-width: 110px;
            border-radius: 0.55rem;
            font-weight: 600;
        }
        @keyframes blog-detail-enter {
            from { opacity: 0; transform: translateY(10px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (max-width: 640px) {
            .blog-detail-lightbox {
                width: calc(100% - 1rem);
                max-height: calc(100% - 1rem);
                border-radius: 0.75rem;
            }
            .blog-detail-lightbox .modal-content {
                max-height: calc(100vh - 1rem);
            }
            .blog-detail-lightbox .modal-header,
            .blog-detail-lightbox .modal-body {
                padding: 1.1rem;
            }
            .blog-detail-meta {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.55rem;
                margin-bottom: 1.25rem;
            }
            .blog-detail-meta > div {
                padding: 0.7rem;
            }
            .blog-detail-lightbox .modal-footer {
                padding: 0.85rem 1.1rem;
            }
        }
    </style>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-blog me-2"></i> All Blog Posts</span>
            <a href="<?php echo htmlspecialchars(adminUrl('blogs.php?action=create')); ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> New Post
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($blogs)): ?>
                            <?php foreach ($blogs as $blog): ?>
                                <?php
                                $blogDetails = [
                                    'id' => $blog['id'],
                                    'title' => $blog['title'] ?? '',
                                    'author' => $blog['author'] ?? '',
                                    'category' => $blog['category_name'] ?? '',
                                    'status' => $blog['status'] ?? '',
                                    'featured' => !empty($blog['is_featured']) ? 'Yes' : 'No',
                                    'created' => adminFormatDate($blog['created_at'] ?? null, 'M d, Y h:i A'),
                                    'slug' => $blog['slug'] ?? '',
                                    'shortDescription' => $blog['short_description'] ?? '',
                                    'content' => $blog['content'] ?? '',
                                    'image' => $blog['featured_image'] ?? '',
                                    'seoTitle' => $blog['seo_title'] ?? '',
                                    'seoDescription' => $blog['seo_description'] ?? '',
                                    'seoKeywords' => $blog['seo_keywords'] ?? '',
                                ];
                                ?>
                                <tr class="blog-detail-row" tabindex="0" role="button"
                                    aria-label="<?php echo htmlspecialchars('View blog: ' . $blogDetails['title']); ?>"
                                    data-blog="<?php echo htmlspecialchars(json_encode($blogDetails, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>">
                                    <td>
                                        <img src="../<?php echo htmlspecialchars($blog['featured_image'] ?: 'assets/img/placeholder.jpg'); ?>"
                                            class="img-thumbnail" style="width: 60px; height: 40px; object-fit: cover;">
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($blog['title']); ?></div>
                                        <small class="text-muted">by <?php echo htmlspecialchars($blog['author']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($blog['category_name']); ?></td>
                                    <td>
                                        <span
                                            class="badge bg-<?php echo $blog['status'] === 'published' ? 'success' : ($blog['status'] === 'draft' ? 'warning' : 'secondary'); ?>">
                                            <?php echo ucfirst($blog['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($blog['is_featured']): ?>
                                            <span class="text-warning"><i class="fas fa-star"></i></span>
                                        <?php else: ?>
                                            <span class="text-muted"><i class="far fa-star"></i></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(adminFormatDate($blog['created_at'] ?? null, 'M d, Y')); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo htmlspecialchars(adminUrl('blogs.php?action=edit&id=' . rawurlencode($blog['id']))); ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="post" action="<?php echo htmlspecialchars(adminUrl('blogs.php')); ?>" onsubmit="return confirm('Delete this blog post?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                                                <input type="hidden" name="delete" value="<?php echo htmlspecialchars($blog['id']); ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete blog post">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No blog posts found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

        <dialog class="blog-detail-lightbox" id="blogDetailModal" aria-labelledby="blogDetailTitle">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="blog-detail-heading">
                        <span class="blog-detail-eyebrow">Blog preview</span>
                        <h2 class="modal-title" id="blogDetailTitle"></h2>
                    </div>
                    <button type="button" class="btn-close" data-modal-close aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img class="blog-detail-image mb-4" id="blogDetailImage" alt="">
                    <dl class="blog-detail-meta">
                        <div><dt>Author</dt><dd id="blogDetailAuthor"></dd></div>
                        <div><dt>Category</dt><dd id="blogDetailCategory"></dd></div>
                        <div><dt>Status</dt><dd id="blogDetailStatus"></dd></div>
                        <div><dt>Featured</dt><dd id="blogDetailFeatured"></dd></div>
                        <div><dt>Created</dt><dd id="blogDetailCreated"></dd></div>
                        <div><dt>Slug</dt><dd id="blogDetailSlug"></dd></div>
                    </dl>
                    <section class="blog-detail-section">
                        <h3>Short description</h3>
                        <p class="blog-detail-description" id="blogDetailDescription"></p>
                    </section>
                    <section class="blog-detail-section">
                        <h3>Full content</h3>
                        <div class="blog-detail-content" id="blogDetailContent"></div>
                    </section>
                    <section class="blog-detail-section">
                        <h3>SEO details</h3>
                        <dl class="blog-detail-meta mb-0">
                            <div><dt>SEO title</dt><dd id="blogDetailSeoTitle"></dd></div>
                            <div><dt>SEO description</dt><dd id="blogDetailSeoDescription"></dd></div>
                            <div><dt>SEO keywords</dt><dd id="blogDetailSeoKeywords"></dd></div>
                        </dl>
                    </section>
                </div>
                <div class="modal-footer">
                    <a class="btn btn-primary" id="blogDetailUpdate" href="#">
                        <i class="fas fa-edit me-1"></i> Update
                    </a>
                    <button type="button" class="btn btn-secondary" data-modal-close>Close</button>
                </div>
            </div>
        </dialog>
    </div>

    <script>
        (() => {
            const modalElement = document.getElementById('blogDetailModal');
            const fields = {
                title: 'blogDetailTitle',
                author: 'blogDetailAuthor',
                category: 'blogDetailCategory',
                status: 'blogDetailStatus',
                featured: 'blogDetailFeatured',
                created: 'blogDetailCreated',
                slug: 'blogDetailSlug',
                shortDescription: 'blogDetailDescription',
                content: 'blogDetailContent',
                seoTitle: 'blogDetailSeoTitle',
                seoDescription: 'blogDetailSeoDescription',
                seoKeywords: 'blogDetailSeoKeywords'
            };

            function showBlogDetails(row) {
                const blog = JSON.parse(row.dataset.blog);
                Object.entries(fields).forEach(([key, id]) => {
                    document.getElementById(id).textContent = blog[key] || '—';
                });

                const image = document.getElementById('blogDetailImage');
                if (blog.image && !blog.image.split('/').includes('..') && /^assets\/img\/blog\/[a-zA-Z0-9_./-]+\.(?:jpe?g|png|webp)$/i.test(blog.image)) {
                    image.src = '../' + blog.image;
                    image.alt = blog.title || 'Blog featured image';
                    image.style.display = 'block';
                } else {
                    image.removeAttribute('src');
                    image.alt = '';
                    image.style.display = 'none';
                }

                document.getElementById('blogDetailUpdate').href =
                    <?php echo json_encode(adminUrl('blogs.php?action=edit&id=')); ?> + encodeURIComponent(blog.id);
                modalElement.showModal();
            }

            document.querySelectorAll('.blog-detail-row').forEach((row) => {
                row.addEventListener('click', (event) => {
                    if (!event.target.closest('a, button, form')) {
                        showBlogDetails(row);
                    }
                });
                row.addEventListener('keydown', (event) => {
                    if ((event.key === 'Enter' || event.key === ' ') && event.target === row) {
                        event.preventDefault();
                        showBlogDetails(row);
                    }
                });
            });

            modalElement.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', () => modalElement.close());
            });
            modalElement.addEventListener('click', (event) => {
                if (event.target === modalElement) {
                    modalElement.close();
                }
            });
        })();
    </script>

<?php endif; ?>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
?>