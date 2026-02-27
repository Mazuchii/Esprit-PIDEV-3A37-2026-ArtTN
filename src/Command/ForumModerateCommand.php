<?php

namespace App\Command;

use App\Entity\ForumPost;
use App\Entity\ForumComment;
use App\Service\ModerationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:forum:moderate',
    description: 'Moderate forum posts and comments',
)]
class ForumModerateCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ModerationService $moderationService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('type', InputArgument::OPTIONAL, 'Type: posts, comments, or all', 'all')
            ->addOption('limit', 'l', InputArgument::OPTIONAL, 'Limit number of items to process', 50)
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Dry run mode - no changes made')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $type = $input->getArgument('type');
        $limit = $input->getOption('limit');
        $dryRun = $input->getOption('dry-run');

        if ($dryRun) {
            $io->warning('DRY RUN MODE - No changes will be made!');
        }

        $io->title('Forum Moderation Command');
        $io->text('Processing: ' . $type);
        $io->text('Limit: ' . $limit);

        $processed = 0;
        $approved = 0;
        $rejected = 0;
        $errors = 0;

        if ($type === 'all' || $type === 'posts') {
            $io->section('Processing Posts');
            
            $pendingPosts = $this->entityManager->getRepository(ForumPost::class)
                ->createQueryBuilder('p')
                ->where('p.moderationStatus = :status')
                ->setParameter('status', 'pending')
                ->setMaxResults($limit)
                ->getQuery()
                ->getResult();

            $io->text('Found ' . count($pendingPosts) . ' pending posts');

            foreach ($pendingPosts as $post) {
                try {
                    $content = $post->getPostTitle() . ' ' . $post->getPostContent();
                    $result = $this->moderationService->analyze($content);
                    
                    if (!$dryRun) {
                        $post->setModerationStatus($result['status']);
                        $post->setModerationScore($result['score']);
                        $post->setModerationReason(implode(', ', $result['reasons']));
                        $post->setModeratedAt(new \DateTimeImmutable());
                        if ($this->getUser()) {
                            $post->setModeratedBy($this->getUser());
                        }
                        $this->entityManager->flush();
                    }

                    $processed++;
                    if ($result['status'] === 'approved') {
                        $approved++;
                        $io->text('�o" Post #' . $post->getId() . ' APPROVED (score: ' . $result['score'] . ')');
                    } elseif ($result['status'] === 'rejected') {
                        $rejected++;
                        $io->text('�o- Post #' . $post->getId() . ' REJECTED (score: ' . $result['score'] . ')');
                    } else {
                        $io->text('�?� Post #' . $post->getId() . ' PENDING (score: ' . $result['score'] . ')');
                    }
                } catch (\Exception $e) {
                    $errors++;
                    $io->error('Error processing post #' . $post->getId() . ': ' . $e->getMessage());
                }
            }
        }

        if ($type === 'all' || $type === 'comments') {
            $io->section('Processing Comments');
            
            $pendingComments = $this->entityManager->getRepository(ForumComment::class)
                ->createQueryBuilder('c')
                ->where('c.moderationStatus = :status')
                ->setParameter('status', 'pending')
                ->setMaxResults($limit)
                ->getQuery()
                ->getResult();

            $io->text('Found ' . count($pendingComments) . ' pending comments');

            foreach ($pendingComments as $comment) {
                try {
                    $result = $this->moderationService->analyze($comment->getCommentContent());
                    
                    if (!$dryRun) {
                        $comment->setModerationStatus($result['status']);
                        $comment->setModerationScore($result['score']);
                        $comment->setModerationReason(implode(', ', $result['reasons']));
                        $comment->setModeratedAt(new \DateTimeImmutable());
                        if ($this->getUser()) {
                            $comment->setModeratedBy($this->getUser());
                        }
                        $this->entityManager->flush();
                    }

                    $processed++;
                    if ($result['status'] === 'approved') {
                        $approved++;
                        $io->text('�o" Comment #' . $comment->getId() . ' APPROVED (score: ' . $result['score'] . ')');
                    } elseif ($result['status'] === 'rejected') {
                        $rejected++;
                        $io->text('�o- Comment #' . $comment->getId() . ' REJECTED (score: ' . $result['score'] . ')');
                    } else {
                        $io->text('�?� Comment #' . $comment->getId() . ' PENDING (score: ' . $result['score'] . ')');
                    }
                } catch (\Exception $e) {
                    $errors++;
                    $io->error('Error processing comment #' . $comment->getId() . ': ' . $e->getMessage());
                }
            }
        }

        $io->section('Summary');
        $io->text('Processed: ' . $processed);
        $io->text('Approved: ' . $approved);
        $io->text('Rejected: ' . $rejected);
        $io->text('Errors: ' . $errors);

        if ($dryRun) {
            $io->warning('DRY RUN MODE - No changes were made!');
        } else {
            $io->success('Moderation complete!');
        }

        return Command::SUCCESS;
    }

    private function getUser()
    {
        // This would need to be injected if we want to track who moderated
        return null;
    }
}
