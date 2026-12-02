<?php

declare(strict_types=1);

namespace AppBundle\Slack;

final class Message implements \JsonSerializable
{
    private ?string $channel = null;
    private ?string $username = null;
    private ?string $text = null;
    private ?string $iconUrl = null;

    /** @var Attachment[] */
    private array $attachments = [];

    /**
     * Blocs Block Kit, laissés hors du JSON tant qu'aucun n'est ajouté.
     *
     * @var list<array<string, mixed>>|null
     */
    private ?array $blocks = null;

    public function getChannel(): ?string
    {
        return $this->channel;
    }

    public function setChannel(string $channel): self
    {
        $this->channel = $channel;
        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(string $text): self
    {
        $this->text = $text;
        return $this;
    }

    public function getIconUrl(): ?string
    {
        return $this->iconUrl;
    }

    public function setIconUrl(string $iconUrl): self
    {
        $this->iconUrl = $iconUrl;
        return $this;
    }

    /**
     * @return Attachment[]
     */
    public function getAttachments(): array
    {
        return $this->attachments;
    }

    public function addAttachment(Attachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getBlocks(): array
    {
        return $this->blocks ?? [];
    }

    /**
     * @param array<string, mixed> $block
     */
    public function addBlock(array $block): self
    {
        $this->blocks[] = $block;
        return $this;
    }

    /**
     * Payload envoyé à Slack : clés en snake_case, valeurs nulles omises.
     * Les blocs Block Kit partent tels quels, nulls imbriqués compris.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_filter([
            'channel' => $this->channel,
            'username' => $this->username,
            'text' => $this->text,
            'icon_url' => $this->iconUrl,
            'attachments' => $this->attachments,
            'blocks' => $this->blocks,
        ], static fn(mixed $value): bool => $value !== null);
    }
}
