package edu.sponsor.controllers;

import edu.sponsor.entities.Evenement;
import edu.sponsor.tools.EventDisplayUtils;
import edu.sponsor.services.EvenementService;
import edu.sponsor.tools.WindowManager;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.geometry.Pos;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.scene.layout.FlowPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.StackPane;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;

import java.io.IOException;
import java.net.URL;
import java.text.SimpleDateFormat;
import java.util.List;
import java.util.Locale;
import java.util.ResourceBundle;
import java.util.stream.Collectors;

public class EvenementListController implements Initializable {

    @FXML private TextField rechercheEvenementTF;
    @FXML private Label nbEvenementsLabel;
    @FXML private FlowPane evenementsContainer;

    private final EvenementService evenementService = new EvenementService();
    private List<Evenement> listeEvenementsComplete;

    @Override
    public void initialize(URL url, ResourceBundle resourceBundle) {
        listeEvenementsComplete = evenementService.getData();
        afficherEvenements(listeEvenementsComplete);
        rechercheEvenementTF.textProperty().addListener((observable, oldValue, newValue) -> filtrerEvenements(newValue));
    }

    private void filtrerEvenements(String texte) {
        if (listeEvenementsComplete == null) {
            return;
        }

        if (texte == null || texte.isBlank()) {
            afficherEvenements(listeEvenementsComplete);
            return;
        }

        String filter = texte.trim().toLowerCase(Locale.ROOT);
        List<Evenement> filteredList = listeEvenementsComplete.stream()
                .filter(evenement -> contient(evenement.getTitre(), filter)
                        || contient(evenement.getCategorie(), filter)
                        || contient(evenement.getLieu(), filter)
                        || contient(evenement.getAdresse(), filter))
                .collect(Collectors.toList());

        afficherEvenements(filteredList);
    }

    private boolean contient(String value, String filter) {
        return value != null && value.toLowerCase(Locale.ROOT).contains(filter);
    }

    private void afficherEvenements(List<Evenement> evenements) {
        evenementsContainer.getChildren().clear();

        if (nbEvenementsLabel != null) {
            nbEvenementsLabel.setText(evenements.size() + " evenements disponibles");
        }

        for (Evenement evenement : evenements) {
            evenementsContainer.getChildren().add(creerCarteEvenement(evenement));
        }
    }

    private VBox creerCarteEvenement(Evenement evenement) {
        VBox card = new VBox(14);
        card.setPrefWidth(330);
        card.setStyle("-fx-background-color: white; -fx-background-radius: 18; -fx-border-color: #e5e7eb; " +
                "-fx-border-radius: 18; -fx-effect: dropshadow(three-pass-box, rgba(0,0,0,0.08), 12, 0, 0, 4);");

        StackPane visual = new StackPane();
        visual.setPrefHeight(150);
        visual.setStyle("-fx-background-color: " + EventDisplayUtils.gradientForCategory(evenement.getCategorie()) + "; " +
                "-fx-background-radius: 18 18 0 0;");

        Label initiale = new Label(extraireInitiale(evenement));
        initiale.setStyle("-fx-font-size: 42px; -fx-text-fill: white; -fx-font-weight: bold;");
        visual.getChildren().add(initiale);

        VBox content = new VBox(10);
        content.setStyle("-fx-padding: 0 18 18 18;");

        HBox titleRow = new HBox();
        titleRow.setAlignment(Pos.CENTER_LEFT);

        Label titre = new Label(evenement.getTitre());
        titre.setStyle("-fx-font-size: 21px; -fx-font-weight: bold; -fx-text-fill: #2c3e50;");

        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);

        Label prix = new Label(String.format(Locale.US, "%.0f DT", evenement.getPrix()));
        prix.setStyle("-fx-background-color: rgba(255,255,255,0.75); -fx-text-fill: #2c3e50; " +
                "-fx-padding: 5 10; -fx-background-radius: 12; -fx-font-weight: bold;");

        titleRow.getChildren().addAll(titre, spacer, prix);

        Label description = new Label(evenement.getDescription() != null ? evenement.getDescription() : "Aucune description.");
        description.setWrapText(true);
        description.setStyle("-fx-text-fill: #5d6d7e; -fx-font-size: 13px;");

        Label details = new Label(buildEventDetails(evenement));
        details.setStyle("-fx-text-fill: #7f8c8d; -fx-font-size: 12px;");

        HBox tags = new HBox(10);
        Label categorie = new Label(evenement.getCategorie() != null ? evenement.getCategorie() : "evenement");
        categorie.setStyle(EventDisplayUtils.badgeStyleForCategory(evenement.getCategorie()));

        Label places = new Label(evenement.getNbPlaces() + " places");
        places.setStyle("-fx-background-color: #eff6ff; -fx-text-fill: #1d4ed8; -fx-padding: 4 10; -fx-background-radius: 12;");
        tags.getChildren().addAll(categorie, places);

        Button sponsoriser = new Button("Sponsoriser");
        sponsoriser.setPrefHeight(40);
        sponsoriser.getStyleClass().add("action-button-gold");
        sponsoriser.setOnAction(event -> ouvrirCataloguePacks(event, evenement));

        content.getChildren().addAll(titleRow, description, details, tags, sponsoriser);
        card.getChildren().addAll(visual, content);
        return card;
    }

    private String extraireInitiale(Evenement evenement) {
        String source = evenement.getCategorie() != null && !evenement.getCategorie().isBlank()
                ? evenement.getCategorie()
                : evenement.getTitre();
        return source == null || source.isBlank() ? "E" : source.substring(0, 1).toUpperCase(Locale.ROOT);
    }

    private String buildEventDetails(Evenement evenement) {
        SimpleDateFormat formatter = new SimpleDateFormat("dd MMM yyyy HH:mm", Locale.FRENCH);
        String date = evenement.getDateEvenement() != null ? formatter.format(evenement.getDateEvenement()) : "Date a definir";
        String lieu = evenement.getLieu() != null ? evenement.getLieu() : "Lieu a definir";
        return date + " • " + lieu;
    }

    private void ouvrirCataloguePacks(ActionEvent event, Evenement evenement) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/PackCatalogue.fxml"));
            Parent root = loader.load();

            PackCatalogueController controller = loader.getController();
            controller.setEvenementSelectionne(evenement);

            Stage stage = (Stage) ((Node) event.getSource()).getScene().getWindow();
            stage.setScene(new Scene(root));
            WindowManager.applyStandardSize(stage);
            stage.show();
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void navigateToSponsors(ActionEvent event) {
        loadPage(event, "/SponsorList.fxml");
    }

    @FXML
    private void navigateToSponsorNavigation(ActionEvent event) {
        loadPage(event, "/SponsorNavigation.fxml");
    }

    private void loadPage(ActionEvent event, String fxmlPath) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            Stage stage = (Stage) ((Node) event.getSource()).getScene().getWindow();
            stage.setScene(new Scene(root));
            WindowManager.applyStandardSize(stage);
            stage.show();
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}
