package com.opga.web;

import jakarta.servlet.RequestDispatcher;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.boot.web.servlet.error.ErrorController;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.servlet.ModelAndView;

/**
 * Renders the project's own error pages for failures raised before Spring MVC, such as a
 * filter-level 403 or an unmapped URL. Spring Boot's default controller answers those requests
 * with JSON when the client sends {@code Accept: * / *}; this application is server-rendered, so
 * every error should keep the same navigation and footer.
 */
@Controller
public class AppErrorController implements ErrorController {

    @RequestMapping("/error")
    public ModelAndView error(HttpServletRequest request) {
        int status = status(request);
        String view = switch (status) {
            case 400 -> "error/400";
            case 403 -> "error/403";
            case 404 -> "error/404";
            default -> "error/500";
        };
        ModelAndView modelAndView = new ModelAndView(view);
        modelAndView.addObject("status", status);
        Object message = request.getAttribute(RequestDispatcher.ERROR_MESSAGE);
        if (message != null && !String.valueOf(message).isBlank()) {
            modelAndView.addObject("errorMessage", String.valueOf(message));
        }
        return modelAndView;
    }

    private int status(HttpServletRequest request) {
        Object value = request.getAttribute(RequestDispatcher.ERROR_STATUS_CODE);
        if (value instanceof Integer code) {
            return code;
        }
        if (value != null) {
            try {
                return Integer.parseInt(value.toString());
            } catch (NumberFormatException ignored) {
                // Fall through to the generic server-error page.
            }
        }
        return 500;
    }
}
