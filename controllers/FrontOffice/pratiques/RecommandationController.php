<?php
/** Recommandations : évaluer les besoins, classer les pratiques, planifier celle qu'on choisit */
class RecommandationController extends ControllerPratiques
{
    public function index(): void
    {
        $this->display(false);
    }

    public function generate(): void
    {
        $this->requirePost(url($this->area, 'recommandation', 'index', ['id' => $this->id()]));
        $this->display(true);
    }

    public function plan(): void
    {
        $farmId = $this->id();
        $recommendationUrl = url($this->area, 'recommandation', 'index', ['id' => $farmId]);
        $this->requirePost($recommendationUrl);

        $farms = new ExploitationDurable();
        $farm = $farms->find($farmId);
        if (!$farm) {
            $this->flash('error', 'Exploitation introuvable.');
            $this->redirect(url($this->area, 'exploitation'));
        }

        $practice = Recommandation::practice(input_string($_POST, 'recommendation'));
        if (!$practice) {
            $this->flash('error', 'Recommandation introuvable.');
            $this->redirect($recommendationUrl);
        }

        $data = [
            'titre' => $practice['titre'],
            'categorie' => $practice['categorie'],
            'description' => $practice['description'],
            'statut' => 'Planifiée',
            'date_application' => trim(input_string($_POST, 'date_application')) ?: null, // date facultative
            'exploitation_id' => $farmId,
        ];
        $model = new Pratique();
        $errors = $model->validate($data, $farms); // mêmes règles que le formulaire d'ajout
        if ($errors) {
            $this->flash('error', reset($errors));
            $this->redirect($recommendationUrl);
        }

        $id = $model->createRecommended(PratiqueEntite::fromArray($data));
        if ($id > 0) {
            $this->flash('success', 'Action durable planifiée avec succès.');
        } else {
            $this->flash('error', 'Cette action est déjà enregistrée ou l’exploitation est indisponible.');
        }
        $this->redirect(url($this->area, 'exploitation', 'show', ['id' => $farmId]));
    }

    private function display(bool $generated): void
    {
        $farm = (new ExploitationDurable())->find($this->id());
        if (!$farm) {
            $this->flash('error', 'Exploitation introuvable.');
            $this->redirect(url($this->area, 'exploitation'));
        }

        $needs = [];
        $errors = [];
        $recommendations = [];
        $analysis = [];
        $aiMessage = '';
        $aiConfigured = Gemini::configured();
        $useAI = !$generated || input_string($_POST, 'use_ai') === '1';
        $submittedNeeds = is_array($_POST['needs'] ?? null) ? $_POST['needs'] : [];

        foreach (Recommandation::NEEDS as $category => $label) {
            $value = $submittedNeeds[$category] ?? null;
            if ($generated && (!is_string($value) || !preg_match('/^[0-5]$/D', $value))) {
                $errors[$category] = 'Sélectionnez un besoin de 0 à 5.';
            }
            $needs[$category] = isset($errors[$category]) || !$generated ? 3 : (int)$value;
        }
        if ($generated && !$errors) {
            $existing = (new Pratique())->byExploitation((int)$farm['id']);
            $recommendations = Recommandation::rank($farm, $needs, $existing);
            if ($recommendations && $useAI && $aiConfigured) {
                try {
                    $analysis = Gemini::explain($farm, $needs, $recommendations);
                    $aiMessage = 'Analyse personnalisée générée avec Google Gemini.';
                } catch (GeminiException $error) {
                    error_log('Gemini recommendations: ' . $error->getMessage());
                    $aiMessage = $error->getMessageUtilisateur() . ' Le classement multicritère reste utilisable.';
                } catch (Throwable $error) {
                    error_log('Gemini recommendations: ' . $error->getMessage());
                    $aiMessage = 'Analyse IA indisponible. Le classement multicritère reste utilisable.';
                }
            } elseif ($useAI && !$aiConfigured) {
                $aiMessage = 'Clé Gemini non configurée. Les recommandations locales sont disponibles.';
            }
        }

        $pageTitle = 'Recommandations intelligentes';
        $active = 'exploitation';
        $this->render('recommandations/index', compact('pageTitle', 'active', 'farm',
            'needs', 'errors', 'recommendations', 'analysis', 'aiMessage', 'aiConfigured', 'useAI', 'generated'));
    }
}
