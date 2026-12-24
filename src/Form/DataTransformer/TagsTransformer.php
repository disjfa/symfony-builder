<?php

namespace App\Form\DataTransformer;

use App\Entity\Tag;
use App\Repository\TagRepository;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\String\Slugger\SluggerInterface;

final readonly class TagsTransformer implements DataTransformerInterface
{
    public const string SEPARATOR = ',';

    public function __construct(
        private TagRepository $tagRepository,
        private SluggerInterface $slugger,
    ) {
    }

    public function transform(mixed $value): string
    {
        $names = [];
        foreach ($value ?? [] as $tag) {
            $names[] = $tag->getName();
        }

        return implode(self::SEPARATOR, $names);
    }

    public function reverseTransform(mixed $value): array
    {
        $names = [];
        foreach (explode(self::SEPARATOR, $value ?? '') as $name) {
            if ('' === $name = trim($name)) {
                continue;
            }

            $slug = $this->slugger->slug($name)->lower()->toString();
            if ('' === $slug) {
                throw new TransformationFailedException(\sprintf('The tag "%s" has an empty slug.', $name), invalidMessage: 'The tag "{{ tag }}" must contain a letter or a number.', invalidMessageParameters: ['{{ tag }}' => $name]);
            }

            $names[$slug] ??= $name;
        }

        if (!$names) {
            return [];
        }

        $slugs = array_map(strval(...), array_keys($names));
        $tags = [];
        foreach ($this->tagRepository->findBy(['slug' => $slugs]) as $tag) {
            $tags[$tag->getSlug()] = $tag;
        }

        foreach ($names as $slug => $name) {
            $tags[$slug] ??= new Tag($name, (string) $slug);
        }

        return array_values($tags);
    }
}
