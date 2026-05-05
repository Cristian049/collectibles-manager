<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Helpers\Validator;

class AuthController extends Controller
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function getLogin(array $params): void
    {
        if (Session::isLoggedIn()) $this->redirect('/dashboard');
        $this->render('auth/login', ['title' => 'Login']);
    }

    public function postLogin(array $params): void
    {
        $email    = $this->input('email', '');
        $password = $this->input('password', '');

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            Session::flash('error', 'Invalid email or password.');
            $this->redirect('/auth/login');
        }

        Session::set('user', [
            'id'       => $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'avatar'   => $user['avatar'],
            'role'     => $user['role'],
        ]);

        $returnTo = Session::get('returnTo', '/dashboard');
        Session::remove('returnTo');
        Session::flash('success', "Welcome back, {$user['username']}!");
        $this->redirect($returnTo);
    }

    public function getRegister(array $params): void
    {
        if (Session::isLoggedIn()) $this->redirect('/dashboard');
        $this->render('auth/register', ['title' => 'Create Account']);
    }

    public function postRegister(array $params): void
    {
        $v = (new Validator($_POST))
            ->required('username', 'Username')
            ->min('username', 3, 'Username')
            ->max('username', 30, 'Username')
            ->required('email', 'Email')
            ->email('email')
            ->required('password', 'Password')
            ->min('password', 6, 'Password');

        if (!$v->passes()) {
            Session::flash('error', $v->firstError());
            $this->redirect('/auth/register');
        }

        if ($this->users->findByEmail($this->input('email'))) {
            Session::flash('error', 'Email already in use.');
            $this->redirect('/auth/register');
        }
        if ($this->users->findByUsername($this->input('username'))) {
            Session::flash('error', 'Username already taken.');
            $this->redirect('/auth/register');
        }

        $id   = $this->users->create($_POST);
        $user = $this->users->findById($id);

        Session::set('user', [
            'id'       => $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'avatar'   => $user['avatar'],
            'role'     => $user['role'],
        ]);

        Session::flash('success', "Welcome to CollectHub, {$user['username']}!");
        $this->redirect('/dashboard');
    }

    public function logout(array $params): void
    {
        Session::destroy();
        $this->redirect('/');
    }
}
