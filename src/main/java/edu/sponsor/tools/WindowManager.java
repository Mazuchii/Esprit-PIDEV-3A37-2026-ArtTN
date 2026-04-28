package edu.sponsor.tools;

import javafx.stage.Stage;

public final class WindowManager {
    private WindowManager() {
    }

    public static void applyStandardSize(Stage stage) {
        stage.setMaximized(false); // Désactive le mode plein écran automatique
        stage.centerOnScreen();    // Centre la fenêtre au milieu de l'écran
    }
}
