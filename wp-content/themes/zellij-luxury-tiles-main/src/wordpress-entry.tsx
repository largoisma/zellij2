import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import { RouterProvider } from "@tanstack/react-router";

import { getRouter } from "./router";
import "./styles.css";

const router = getRouter();
const mountNode = document.getElementById("zellij-app");

if (mountNode) {
  createRoot(mountNode).render(
    <StrictMode>
      <RouterProvider router={router} />
    </StrictMode>,
  );
}
