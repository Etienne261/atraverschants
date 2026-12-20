<?php

namespace App\Controller;

use App\Form\ContactType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/contact")
 */
class ContactController extends AbstractController
{
    /**
     * @Route("/", name="contact_index", methods={"GET","POST"})
     */
    public function index(Request $request, MailerInterface $mailer): Response
    {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contactFormData = $form->getData();
            $senderEmail = filter_var((string) ($contactFormData['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            $bodyText = trim((string) ($contactFormData['Message'] ?? ''));

            if ($senderEmail !== false && $bodyText !== '') {
                $message = (new Email())
                    ->from(new Address('noreply@atraverschants.fr', 'Chorale À Travers Chants'))
                    ->replyTo($senderEmail)
                    ->to('rivet.etienne@yahoo.fr')
                    ->subject('Nouveau message depuis atraverschants74270.cheapo.fr')
                    ->text('Expéditeur : ' . $senderEmail . \PHP_EOL . \PHP_EOL . $bodyText);

                $mailer->send($message);
                $this->addFlash('success', 'Votre message a bien été envoyé.');
                return $this->redirectToRoute('contact_index');
            }
        }

        return $this->render('contact/index.html.twig', [
            'our_form' => $form->createView(),
        ]);
    }
}
