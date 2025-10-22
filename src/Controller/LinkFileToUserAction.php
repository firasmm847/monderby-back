<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\UserService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class LinkFileToUserAction
{
    private $doctrine;
    private $user;
    private $container;
    private $userService;
    private $authorizationChecker;

    public function __construct(ManagerRegistry $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, UserService $userService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->userService = $userService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): User
    {
        $em = $this->doctrine->getManager();
        $user = $em->getRepository(User::class)->find($request->get('id'));
        if (null == $user) {
            throw new NotFoundHttpException('The user does not exist');
        }

        if (!$request->files->get('imageFile')) {
            throw new NotFoundHttpException('imageFile not found');
        }
        $user = $this->userService->saveFile($user, $request->files->get('imageFile'));

        return $user;
    }
}
