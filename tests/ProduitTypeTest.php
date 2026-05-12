<?php

namespace App\Tests;

use App\Entity\Produit;
use App\Form\ProduitType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

class ProduitTypeTest extends TypeTestCase
{
    protected function getExtensions(): array
    {
        return [
            new ValidatorExtension(Validation::createValidator()),
        ];
    }

    public function testSubmitValidData()
    {
        $formData = [
            'nom' => 'Valid Product Name',
            'prix' => 100.0,
            'stock' => 5,
            'category' => 'Livres',
            'description' => 'A valid description',
            'image' => 'https://example.com/image.jpg',
        ];

        $produit = new Produit();
        $form = $this->factory->create(ProduitType::class, $produit);

        $form->submit($formData);

        $this->assertTrue($form->isSynchronized());
        $this->assertEquals($produit, $form->getData());

        $view = $form->createView();
        $children = $view->children;

        foreach (array_keys($formData) as $key) {
            $this->assertArrayHasKey($key, $children);
        }
        $this->assertSame('https://example.com/image.jpg', $produit->getImage());
    }

    public function testNomCannotBeEmpty()
    {
        $formData = [
            'nom' => '',
            'prix' => 100.0,
            'stock' => 5,
            'category' => 'Livres',
            'description' => 'A valid description',
        ];

        $produit = new Produit();
        $form = $this->factory->create(ProduitType::class, $produit);

        $form->submit($formData);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->get('nom')->getErrors());
        $this->assertEquals('Le nom est obligatoire.', $form->get('nom')->getErrors()[0]->getMessage());
    }

    public function testNomCannotExceed30Characters()
    {
        $formData = [
            'nom' => str_repeat('a', 31), // 31 characters
            'prix' => 100.0,
            'stock' => 5,
            'category' => 'Livres',
            'description' => 'A valid description',
        ];

        $produit = new Produit();
        $form = $this->factory->create(ProduitType::class, $produit);

        $form->submit($formData);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->get('nom')->getErrors());
        $this->assertEquals('Le nom ne peut pas dépasser 30 caractères.', $form->get('nom')->getErrors()[0]->getMessage());
    }

    public function testNomCanBeUpTo30Characters()
    {
        $formData = [
            'nom' => str_repeat('a', 30), // Exactly 30 characters
            'prix' => 100.0,
            'stock' => 5,
            'category' => 'Livres',
            'description' => 'A valid description',
        ];

        $produit = new Produit();
        $form = $this->factory->create(ProduitType::class, $produit);

        $form->submit($formData);

        $this->assertTrue($form->isValid());
    }

    public function testImageMustBeAValidUrl()
    {
        $formData = [
            'nom' => 'Valid Product Name',
            'prix' => 100.0,
            'stock' => 5,
            'category' => 'Livres',
            'description' => 'A valid description',
            'image' => 'not a url',
        ];

        $produit = new Produit();
        $form = $this->factory->create(ProduitType::class, $produit);

        $form->submit($formData);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->get('image')->getErrors());
        $this->assertEquals('Veuillez saisir une URL valide pour l\'image.', $form->get('image')->getErrors()[0]->getMessage());
    }
}
