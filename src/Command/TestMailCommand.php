<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsCommand(
    name: 'app:test-mail',
    description: 'Test l\'envoi d\'email avec la configuration actuelle',
)]
class TestMailCommand extends Command
{
    public function __construct(
        private MailerInterface $mailer
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        try {
            $email = (new Email())
                ->from('yesmine.chourou@esprit.tn')
                ->to('yesmine.chourou@esprit.tn')
                ->subject('�o. Test Art.tn - ' . date('d/m/Y H:i'))
                ->text('Félicitations ! Votre configuration email fonctionne parfaitement !')
                ->html('<h1 style="color: #4F2E14;">�o. Test réussi !</h1>
                        <p style="font-size: 16px;">Votre serveur mail est correctement configuré.</p>
                        <p style="color: #666;">Art.tn - ' . date('d/m/Y H:i') . '</p>');
            
            $this->mailer->send($email);
            $io->success('Email envoyé avec succès ! Vérifiez votre boîte de réception.');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('Erreur : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}