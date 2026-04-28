package edu.sponsor.controllers;

import edu.sponsor.tools.WindowManager;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.stage.Stage;

import java.io.IOException;

public class SponsorNavigationController {

    @FXML
    private void navigateToDonations(ActionEvent event) {
        loadPage(event, "/SponsorList.fxml");
    }

    @FXML
    private void navigateToPacks(ActionEvent event) {
        loadPage(event, "/PackCatalogue.fxml");
    }

    @FXML
    private void navigateToEvents(ActionEvent event) {
        loadPage(event, "/EvenementList.fxml");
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
