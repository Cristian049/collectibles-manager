<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CollectionRepository;
use App\Helpers\CloudinaryHelper;
use App\Helpers\Validator;

class CollectionController extends Controller
{
    private CollectionRepository $repo;

    public function __construct()
    {
        $this->repo = new CollectionRepository();
    }

    public function index(array $params): void
    {
        $collections = $this->repo->findPublic();
        $this->render('collections/index', compact('collections'));
    }

    public function show(array $params): void
    {
        $collection = $this->repo->findByIdWithItems((int) $params['id']);
        if (!$collection) { http_response_code(404); $this->render('errors/404'); return; }
        if (!$collection['is_public'] && (!Session::isLoggedIn() || $collection['user_id'] !== Session::user()['id'])) {
            http_response_code(403); $this->render('errors/403'); return;
        }
        $this->render('collections/show', compact('collection'));
    }

    public function getNew(array $params): void
    {
        $this->requireAuth();
        $this->render('collections/form', ['title' => 'New Collection', 'collection' => null]);
    }

    public function store(array $params): void
    {
        $this->requireAuth();
        $v = (new Validator($_POST))->required('name', 'Name');
        if (!$v->passes()) { Session::flash('error', $v->firstError()); $this->redirect('/collections/new'); }

        $cover = null;
        $file  = $this->file('cover_image');
        if ($file) $cover = CloudinaryHelper::upload($file['tmp_name'], 'collectibles-manager/collections');

        $id = $this->repo->create(array_merge($_POST, [
            'cover_image'           => $cover['url']       ?? null,
            'cover_image_public_id' => $cover['public_id'] ?? null,
        ]), Session::user()['id']);

        Session::flash('success', 'Collection created!');
        $this->redirect("/collections/{$id}");
    }

    public function getEdit(array $params): void
    {
        $this->requireAuth();
        $collection = $this->repo->findById((int) $params['id']);
        if (!$collection || $collection['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Not allowed.'); $this->redirect('/collections');
        }
        $this->render('collections/form', ['title' => "Edit — {$collection['name']}", 'collection' => $collection]);
    }

    public function update(array $params): void
    {
        $this->requireAuth();
        $collection = $this->repo->findById((int) $params['id']);
        if (!$collection || $collection['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Not allowed.'); $this->redirect('/collections');
        }

        $updateData = array_merge($_POST, [
            'cover_image'           => $collection['cover_image'],
            'cover_image_public_id' => $collection['cover_image_public_id'],
        ]);

        $file = $this->file('cover_image');
        if ($file) {
            if ($collection['cover_image_public_id']) CloudinaryHelper::delete($collection['cover_image_public_id']);
            $cover = CloudinaryHelper::upload($file['tmp_name'], 'collectibles-manager/collections');
            $updateData['cover_image']           = $cover['url'];
            $updateData['cover_image_public_id'] = $cover['public_id'];
        }

        $this->repo->update($collection['id'], $updateData);
        Session::flash('success', 'Collection updated!');
        $this->redirect("/collections/{$collection['id']}");
    }

    public function delete(array $params): void
    {
        $this->requireAuth();
        $collection = $this->repo->findById((int) $params['id']);
        if (!$collection || $collection['user_id'] !== Session::user()['id']) {
            Session::flash('error', 'Not allowed.'); $this->redirect('/collections');
        }
        if ($collection['cover_image_public_id']) CloudinaryHelper::delete($collection['cover_image_public_id']);
        $this->repo->delete($collection['id']);
        Session::flash('success', 'Collection deleted.');
        $this->redirect('/dashboard');
    }

    public function apiIndex(array $params): void
    {
        $this->json($this->repo->findPublic());
    }
}
