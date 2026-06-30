<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\CustomerRepository;
use App\Service\Notification\FcmSender;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class SendNotificationController extends AbstractController
{
    #[Route('/admin/send-notification', name: 'admin_send_notification')]
    public function __invoke(Request $request, CustomerRepository $customers, FcmSender $fcm): Response
    {
        $sent = null;

        if ($request->isMethod('POST')) {
            $title = trim((string) $request->request->get('title'));
            $body = trim((string) $request->request->get('body'));

            if ($title !== '' && $body !== '') {
                $count = 0;
                foreach ($customers->findAll() as $customer) {
                    $count += $fcm->sendToCustomer($customer, $title, $body, ['type' => 'broadcast']);
                }
                $sent = $count;
                $this->addFlash('success', 'admin.flash.broadcast_sent');
            }
        }

        return $this->render('admin/send_notification.html.twig', ['sent' => $sent]);
    }
}
