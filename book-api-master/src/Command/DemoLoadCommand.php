<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Book;
use App\Entity\Category;
use App\Entity\MediaObject;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:demo:load', description: 'Fill an empty database with sample books')]
class DemoLoadCommand extends Command
{
    private const BOOKS = [
        'Classics' => [
            ['Pride and Prejudice', 'Jane Austen, 1813', 'Elizabeth Bennet and Mr Darcy learn how wrong a first impression can be.'],
            ['Moby-Dick', 'Herman Melville, 1851', 'Captain Ahab hunts the white whale that took his leg.'],
            ['Quo Vadis', 'Henryk Sienkiewicz, 1896', 'A Roman officer falls in love with a Christian in the time of Nero.'],
        ],
        'Science fiction' => [
            ['The Time Machine', 'H. G. Wells, 1895', 'A traveller visits the year 802,701 and finds two kinds of people.'],
            ['Twenty Thousand Leagues Under the Seas', 'Jules Verne, 1870', 'Three prisoners cross the oceans aboard the submarine Nautilus.'],
            ['Frankenstein', 'Mary Shelley, 1818', 'A student gives life to a creature and then turns away from it.'],
        ],
        'Detective' => [
            ['The Hound of the Baskervilles', 'Arthur Conan Doyle, 1902', 'Sherlock Holmes looks for the truth behind a family curse on the moor.'],
            ['The Moonstone', 'Wilkie Collins, 1868', 'A priceless diamond disappears on the night it is given away.'],
        ],
    ];

    private const COLOURS = ['#7c2d12', '#1e3a8a', '#14532d', '#581c87', '#0f766e', '#9f1239', '#334155', '#92400e'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%/public/media')]
        private string $mediaDirectory
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->entityManager->getRepository(Book::class)->count([]) > 0) {
            $output->writeln('The database already has books, nothing to do.');

            return Command::SUCCESS;
        }

        $number = 0;

        foreach (self::BOOKS as $categoryName => $books) {
            $category = (new Category())->setName($categoryName);
            $this->entityManager->persist($category);

            foreach ($books as [$name, $description, $text]) {
                $picture = new MediaObject();
                $picture->filePath = $this->drawCover(++$number, $name);
                $this->entityManager->persist($picture);

                $this->entityManager->persist(
                    (new Book())
                        ->setName($name)
                        ->setDescription($description)
                        ->setText($text)
                        ->setCategory($category)
                        ->setPicture($picture)
                );
            }
        }

        $this->entityManager->flush();
        $output->writeln($number . ' sample books added.');

        return Command::SUCCESS;
    }

    private function drawCover(int $number, string $title): string
    {
        $lines = '';
        foreach (explode("\n", wordwrap($title, 14)) as $index => $line) {
            $lines .= sprintf('<tspan x="30" y="%d">%s</tspan>', 90 + $index * 38, htmlspecialchars($line, ENT_XML1));
        }

        $fileName = "sample-cover-{$number}.svg";
        $colour = self::COLOURS[$number % count(self::COLOURS)];

        file_put_contents(
            "{$this->mediaDirectory}/{$fileName}",
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 450">'
            . "<rect width=\"300\" height=\"450\" fill=\"{$colour}\"/>"
            . '<rect x="15" y="15" width="270" height="420" fill="none" stroke="#fff" stroke-opacity=".5"/>'
            . "<text fill=\"#fff\" font-family=\"Georgia, serif\" font-size=\"30\">{$lines}</text></svg>"
        );

        return $fileName;
    }
}
